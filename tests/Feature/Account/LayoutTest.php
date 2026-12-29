<?php

namespace Tests\Feature\Account;

use App\Models\Ad;
use App\Models\Conversation;
use App\Models\User;
use App\Support\LayoutData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class LayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_running_ads_are_shown_and_they_are_read_once(): void
    {
        Ad::factory()->create(['name' => 'Yandaki reklam', 'placement' => 'sidebar', 'is_active' => true]);
        Ad::factory()->create(['name' => 'Alttaki reklam', 'placement' => 'footer', 'is_active' => true]);
        Ad::factory()->create(['name' => 'Kapalı reklam', 'placement' => 'sidebar', 'is_active' => false]);

        DB::enableQueryLog();
        $this->actingAs(User::factory()->create()->fresh())->get('/ayarlar')
            ->assertSee('alt="Yandaki reklam"', false)
            ->assertSee('alt="Alttaki reklam"', false)
            ->assertSee('rel="sponsored noopener"', false)
            ->assertDontSee('Kapalı reklam');

        $this->assertCount(1, collect(DB::getQueryLog())->filter(fn (array $query) => str_contains($query['query'], 'from "ads"')));
    }

    public function test_unread_conversations_are_those_with_news_since_the_last_visit(): void
    {
        $user = User::factory()->create()->fresh();
        $attach = function (?string $message, ?string $read, ?string $left = null) use ($user): void {
            $conversation = Conversation::forceCreate(['subject' => 'Selam', 'last_message_at' => $message]);
            $messageId = $conversation->messages()->create(['user_id' => $user->id, 'body' => 'Selam'])->id;
            // Whether the latest message was seen is what counts, not the clock.
            $seen = $read !== null && $read > $message ? $messageId : null;
            $conversation->participants()->attach($user, ['last_read_at' => $read, 'last_read_message_id' => $seen, 'left_at' => $left]);
        };

        $attach('2026-01-02 10:00:00', '2026-01-01 10:00:00');
        $attach('2026-01-02 10:00:00', null);
        $attach('2026-01-02 10:00:00', '2026-01-03 10:00:00');
        $attach('2026-01-02 10:00:00', null, '2026-01-02 11:00:00');

        $this->assertSame(2, LayoutData::unreadConversations($user));
    }

    #[TestWith([404])]
    #[TestWith([500])]
    #[TestWith([503])]
    public function test_error_pages_do_not_need_the_database(int $code): void
    {
        DB::shouldReceive('connection')->never();

        $this->view("errors.$code")->assertSee(__("ui.errors.$code")[0]);
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/login')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }
}
