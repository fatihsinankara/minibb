<?php

namespace Tests\Feature\Messages;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Support\LayoutData;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Forum\ForumTestCase;

class MessageTest extends ForumTestCase
{
    private User $alice;

    private User $bob;

    protected function setUp(): void
    {
        parent::setUp();

        $this->alice = User::factory()->create(['username' => 'alice']);
        $this->bob = User::factory()->create(['username' => 'bob']);
    }

    private function start(): Conversation
    {
        $this->actingAs($this->alice)
            ->post('/mesajlar', ['recipient' => 'bob', 'subject' => 'Selam', 'body' => '**Merhaba** Bob'])->assertStatus(302)->assertSessionHasNoErrors()
            ->assertSessionHasNoErrors();

        return Conversation::latest('id')->firstOrFail();
    }

    public function test_a_reply_in_the_same_second_as_the_last_visit_is_unread(): void
    {
        $this->freezeSecond();
        $conversation = $this->start();
        $this->actingAs($this->bob)->get("/mesajlar/{$conversation->id}")->assertOk();
        $this->assertSame(0, LayoutData::unreadConversations($this->bob->fresh()));

        app('request')->attributes->remove('layout.unread_conversations');
        $this->actingAs($this->alice)->post("/mesajlar/{$conversation->id}", ['body' => 'Orada mısın?'])->assertRedirect();

        $this->actingAs($this->bob)->get('/mesajlar')->assertViewHas('conversations', fn ($conversations) => $conversations->first()->unread);
        app('request')->attributes->remove('layout.unread_conversations');
        $this->assertSame(1, LayoutData::unreadConversations($this->bob->fresh()));
    }

    public function test_start_read_and_reply(): void
    {
        $conversation = $this->start();

        $this->travel(1)->minutes();
        $this->actingAs($this->bob)->get('/mesajlar')->assertViewHas('conversations', function ($conversations) {
            $first = $conversations->first();

            return $first->unread && $first->other->is($this->alice) && $first->excerpt === 'Merhaba Bob';
        });
        $this->assertSame(1, LayoutData::unreadConversations($this->bob->fresh()));

        $this->get("/mesajlar/{$conversation->id}")->assertOk()->assertViewHas('canReply', true);
        $this->get('/mesajlar')->assertViewHas('conversations', fn ($conversations) => ! $conversations->first()->unread);

        $this->travel(1)->minutes();
        $this->post("/mesajlar/{$conversation->id}", ['body' => 'Selam Alice'])->assertSessionHasNoErrors();
        $this->actingAs($this->alice)->get('/mesajlar')->assertViewHas('conversations', fn ($conversations) => $conversations->first()->unread);
        $this->get('/mesajlar/yeni?alici=bob')->assertViewHas('recipient', 'bob');
    }

    public function test_show_opens_on_the_last_page(): void
    {
        $conversation = $this->start();
        Message::factory()->count(20)->create(['conversation_id' => $conversation->id, 'user_id' => $this->bob->id]);

        $this->get("/mesajlar/{$conversation->id}")->assertViewHas('messages', fn ($messages) => $messages->currentPage() === 2 && $messages->count() === 1);
        $this->get("/mesajlar/{$conversation->id}?page=1")->assertViewHas('messages', fn ($messages) => $messages->count() === 20);
    }

    /** @return array<string, array{string}> */
    public static function outsiders(): array
    {
        return ['member' => ['member'], 'moderator' => ['moderator'], 'admin' => ['admin']];
    }

    #[DataProvider('outsiders')]
    public function test_outsiders_cannot_touch_a_conversation(string $role): void
    {
        $conversation = $this->start();
        $this->actingAs(User::factory()->create()->forceFill(['role' => $role]));
        auth()->user()->save();

        $this->get("/mesajlar/{$conversation->id}")->assertNotFound();
        $this->post("/mesajlar/{$conversation->id}", ['body' => 'Sızdım'])->assertNotFound();
        $this->delete("/mesajlar/{$conversation->id}")->assertNotFound();
        $this->get('/mesajlar')->assertViewHas('conversations', fn ($conversations) => $conversations->isEmpty());
    }

    public function test_guests_and_non_participants_cannot_write(): void
    {
        $this->get('/mesajlar')->assertRedirect('/login');
        $this->post('/mesajlar')->assertRedirect('/login');

        foreach ([User::factory()->unverified()->create(), User::factory()->banned()->create()] as $user) {
            $this->actingAs($user);
            $this->get('/mesajlar')->assertOk();
            $this->get('/mesajlar/yeni')->assertForbidden();
            $this->post('/mesajlar', ['recipient' => 'bob', 'subject' => 'Selam', 'body' => 'Merhaba'])->assertForbidden();
        }
    }

    public function test_recipient_rules(): void
    {
        User::factory()->banned()->create(['username' => 'kotu']);
        $this->actingAs($this->alice);

        foreach (['alice', 'kotu', 'yok'] as $recipient) {
            $this->post('/mesajlar', ['recipient' => $recipient, 'subject' => 'Selam', 'body' => 'Merhaba'])
                ->assertSessionHasErrors('recipient');
        }

        $this->assertDatabaseCount('conversations', 0);
    }

    public function test_banned_participant_blocks_replies(): void
    {
        $conversation = $this->start();
        $this->bob->forceFill(['banned_at' => now()])->save();

        $this->get("/mesajlar/{$conversation->id}")->assertViewHas('canReply', false);
        $this->post("/mesajlar/{$conversation->id}", ['body' => 'Orada mısın?'])->assertForbidden();
        $this->actingAs($this->bob)->post("/mesajlar/{$conversation->id}", ['body' => 'Buradayım'])->assertForbidden();
    }

    public function test_leaving(): void
    {
        $conversation = $this->start();

        $this->actingAs($this->bob)->delete("/mesajlar/{$conversation->id}")->assertRedirect('/mesajlar');
        $this->get("/mesajlar/{$conversation->id}")->assertNotFound();
        $this->get('/mesajlar')->assertViewHas('conversations', fn ($conversations) => $conversations->isEmpty());

        // A reply brings it back.
        $this->actingAs($this->alice)->post("/mesajlar/{$conversation->id}", ['body' => 'Bir şey daha'])->assertSessionHasNoErrors();
        $this->actingAs($this->bob)->get("/mesajlar/{$conversation->id}")->assertOk();

        $this->delete("/mesajlar/{$conversation->id}");
        $this->actingAs($this->alice)->delete("/mesajlar/{$conversation->id}");
        $this->assertModelMissing($conversation);
        $this->assertDatabaseCount('messages', 0);
    }

    public function test_limits_and_staff_exemption(): void
    {
        $conversation = $this->start();
        $new = ['recipient' => 'bob', 'subject' => 'Selam', 'body' => 'Merhaba'];

        for ($i = 0; $i < 4; $i++) {
            $this->post('/mesajlar', $new)->assertSessionHasNoErrors();
        }
        $this->post('/mesajlar', $new)->assertSessionHasErrors('body');

        for ($i = 0; $i < 20; $i++) {
            $this->post("/mesajlar/{$conversation->id}", ['body' => 'Yanıt'])->assertSessionHasNoErrors();
        }
        $this->post("/mesajlar/{$conversation->id}", ['body' => 'Yanıt'])->assertSessionHasErrors('body');

        $this->actingAs(User::factory()->moderator()->create());
        for ($i = 0; $i < 6; $i++) {
            $this->post('/mesajlar', $new)->assertSessionHasNoErrors();
        }
    }
}
