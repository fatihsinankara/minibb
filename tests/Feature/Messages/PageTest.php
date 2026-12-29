<?php

namespace Tests\Feature\Messages;

use App\Actions\Forum\StartConversation;
use App\Models\Message;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Forum\ForumTestCase;

class PageTest extends ForumTestCase
{
    /** @return array<string, array{string|null}> */
    public static function roles(): array
    {
        return ['member' => [null], 'moderator' => ['moderator'], 'admin' => ['admin']];
    }

    #[DataProvider('roles')]
    public function test_pages_render(?string $role): void
    {
        $factory = User::factory();
        $user = ($role ? $factory->{$role}() : $factory)->create();
        $other = User::factory()->create();
        $this->actingAs($user);

        $this->get('/mesajlar')->assertOk()->assertSee(__('messages.empty'));
        $this->get("/mesajlar/yeni?alici={$other->username}")->assertOk()->assertSee('value="'.$other->username.'"', false);

        $conversation = app(StartConversation::class)->handle($other, $user, 'Ortak proje', '**Selam** <script>alert(1)</script>');

        $this->get('/mesajlar')->assertOk()->assertSee('Ortak proje')->assertSee($other->username)->assertSee(__('messages.unread'));
        $this->get("/mesajlar/{$conversation->id}")->assertOk()
            ->assertSee('<strong>Selam</strong>', false)->assertDontSee('<script>alert(1)', false)
            ->assertSee(route('messages.store', $conversation))->assertSee(__('messages.confirm_leave'));
    }

    public function test_pagination_and_blocked_reply(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $conversation = app(StartConversation::class)->handle($user, $other, 'Uzun konuşma', 'Merhaba');
        Message::factory()->count(20)->create(['conversation_id' => $conversation->id, 'user_id' => $other->id]);
        $other->forceFill(['banned_at' => now()])->save();
        $this->actingAs($user);

        $this->get("/mesajlar/{$conversation->id}")->assertOk()->assertSee('?page=1', false)
            ->assertSee(__('messages.other_banned'))->assertDontSee('name="body"', false);
    }
}
