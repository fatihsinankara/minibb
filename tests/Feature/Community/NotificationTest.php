<?php

namespace Tests\Feature\Community;

use App\Actions\Forum\CreateComment;
use App\Actions\Forum\DeleteComment;
use App\Models\Discussion;
use App\Models\User;
use App\Support\Markdown;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Forum\ForumTestCase;

class NotificationTest extends ForumTestCase
{
    private function reply(Discussion $discussion, User $user, string $body): void
    {
        app(CreateComment::class)->handle($user, $discussion, ['body' => $body]);
    }

    /** @return list<string> */
    private function kinds(User $user): array
    {
        return $user->notifications()->pluck('type')->all();
    }

    public function test_one_notification_per_person_quote_then_mention_then_reply(): void
    {
        $owner = User::factory()->create(['username' => 'sahip']);
        $quoted = User::factory()->create(['username' => 'fiber_fan']);
        $mentioned = User::factory()->create(['username' => 'bahsedilen']);
        $inCode = User::factory()->create(['username' => 'koddaki']);
        $banned = User::factory()->banned()->create(['username' => 'yasakli']);
        $writer = User::factory()->create(['username' => 'yazar']);
        $discussion = $this->discussion($owner);

        $this->reply($discussion, $writer, "> **fiber\\_fan yazdı:**\n>\n> selam @koddaki\n\n@fiber_fan @bahsedilen @yasakli @yazar\n\n`@koddaki`\n\n```\n@koddaki\n```");

        $this->assertSame(['quote'], $this->kinds($quoted));
        $this->assertSame(['mention'], $this->kinds($mentioned));
        $this->assertSame(['reply'], $this->kinds($owner));
        $this->assertSame([], $this->kinds($inCode));
        $this->assertSame([], $this->kinds($banned));
        $this->assertSame([], $this->kinds($writer));

        $this->reply($discussion, $writer, "> **@sahip** yazdı:\n> merhaba\n\n@sahip");
        $this->assertEqualsCanonicalizing(['quote', 'reply'], $this->kinds($owner));
    }

    public function test_mentions_are_capped_and_edits_send_nothing(): void
    {
        $users = User::factory(12)->create();
        $writer = User::factory()->create();
        $discussion = $this->discussion($writer);
        $comment = $this->comment($discussion, $writer);
        $body = $users->map(fn (User $user) => "@{$user->username}")->implode(' ');

        $this->actingAs($writer)->put("/yorum/{$comment->id}", ['body' => $body])->assertRedirect();
        $this->assertDatabaseCount('notifications', 0);

        $this->reply($discussion, $writer, $body);
        $this->assertDatabaseCount('notifications', 10);
    }

    public function test_index_show_and_read_all(): void
    {
        $owner = User::factory()->create();
        $discussion = $this->discussion($owner);
        $comment = $this->comment($discussion);
        $this->comment($discussion);
        $id = $owner->notifications()->get()->firstWhere('data.comment_id', $comment->id)->id;

        $this->actingAs(User::factory()->create())->get("/bildirimler/{$id}")->assertNotFound();

        $this->actingAs($owner)->get("/bildirimler/{$id}")->assertRedirect("/yorum/{$comment->id}");
        $this->assertSame(1, $owner->unreadNotifications()->count());

        app(DeleteComment::class)->handle($comment);
        $this->get("/bildirimler/{$id}")->assertRedirect('/bildirimler');
        $this->get('/bildirimler')->assertOk()->assertViewHas('notifications', fn ($page) => $page->total() === 2
            && $page->filter(fn ($n) => $n->title === null)->count() === 1);

        $this->post('/bildirimler/okundu')->assertRedirect();
        $this->assertSame(0, $owner->unreadNotifications()->count());
    }

    public function test_mentions_become_links(): void
    {
        User::factory()->create(['username' => 'fiber_fan']);
        DB::enableQueryLog();

        $html = Markdown::toHtml('@fiber_fan, @yokboyle a@fiber_fan.com `@fiber_fan` [@fiber_fan](/x)');

        $this->assertCount(1, DB::getQueryLog());
        $this->assertSame(1, substr_count($html, 'href="/uye/fiber_fan"'));
        $this->assertStringContainsString('@yokboyle', $html);

        DB::flushQueryLog();
        Markdown::toHtml('düz metin');
        $this->assertCount(0, DB::getQueryLog());
    }
}
