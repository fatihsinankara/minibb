<?php

namespace Tests\Feature\Forum;

use App\Actions\Forum\DeleteComment;
use App\Actions\Forum\DeleteDiscussion;
use App\Models\Discussion;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;

class HardeningTest extends ForumTestCase
{
    public function test_a_long_transliterated_slug_fits_its_column(): void
    {
        $discussion = $this->discussion();

        $discussion->update(['title' => str_repeat('щ', 150)]);
        $this->assertLessThanOrEqual(180, strlen($discussion->slug));
        $this->assertStringEndsNotWith('-', $discussion->slug);

        $discussion->update(['title' => str_repeat('a', 179).' bcdef']);
        $this->assertSame(str_repeat('a', 179), $discussion->slug);

        $discussion->update(['title' => '!!!!!']);
        $this->assertSame('konu', $discussion->slug);
    }

    public function test_query_keys_cannot_replace_route_parameters(): void
    {
        $discussion = $this->discussion();

        $this->get("/konu/{$discussion->id}/yanlis?discussion=4&page=2&slug=x")
            ->assertStatus(302)
            ->assertRedirect($discussion->url().'?discussion=4&page=2&slug=x');
    }

    public function test_is_pinned_follows_pinned_at(): void
    {
        $discussion = $this->discussion();
        $this->actingAs(User::factory()->moderator()->create());
        $pinned = fn () => Discussion::whereKey($discussion->id)->value('is_pinned');

        $this->assertFalse($pinned());
        $this->post("/yonetim/konu/{$discussion->id}/sabitle")->assertRedirect();
        $this->assertTrue($pinned());
        $this->delete("/yonetim/konu/{$discussion->id}/sabitle")->assertRedirect();
        $this->assertFalse($pinned());
    }

    public function test_read_all_brings_read_counts_up_to_date(): void
    {
        $reader = User::factory()->create();
        $discussion = $this->discussion();
        $this->comment($discussion);
        $this->actingAs($reader)->get($discussion->url())->assertOk();

        $this->travel(1)->minutes();
        $this->comment($discussion);
        $this->comment($discussion);
        $this->actingAs($reader)->post('/okundu')->assertRedirect();

        $this->travel(1)->minutes();
        $this->comment($discussion);

        $this->assertSame(1, Discussion::forListing($reader->fresh())->findOrFail($discussion->id)->unread_count);
    }

    /** @return array<string, array{string, array<string, mixed>}> */
    public static function staffWithoutGoodStanding(): array
    {
        return [
            'banned' => ['moderator', ['banned_at' => '2026-01-01 00:00:00']],
            'unverified' => ['admin', ['email_verified_at' => null]],
        ];
    }

    /** @param array<string, mixed> $state */
    #[DataProvider('staffWithoutGoodStanding')]
    public function test_banned_or_unverified_staff_do_not_see_deleted_content(string $role, array $state): void
    {
        $discussion = $this->discussion();
        $comment = $this->comment($discussion);
        app(DeleteComment::class)->handle($comment);
        $this->actingAs(User::factory()->create(['role' => $role, ...$state]));

        $this->get($discussion->url())->assertOk()->assertViewHas('comments', fn ($comments) => $comments->isEmpty());
        $this->get("/yorum/{$comment->id}")->assertNotFound();

        app(DeleteDiscussion::class)->handle($discussion);
        $this->get($discussion->url())->assertNotFound();
        $this->post("/konu/{$discussion->id}/yorum", ['body' => 'Yanıt'])->assertNotFound();
    }

    /** @return array<string, array{string, string, string}> method, path, field */
    public static function textFields(): array
    {
        return [
            'title' => ['post', '/konu', 'title'],
            'discussion body' => ['post', '/konu', 'body'],
            'edit' => ['put', '/konu/1', 'body'],
            'comment' => ['post', '/konu/1/yorum', 'body'],
            'draft' => ['post', '/taslaklar', 'body'],
            'preview' => ['post', '/onizleme', 'body'],
            'message subject' => ['post', '/mesajlar', 'subject'],
            'message body' => ['post', '/mesajlar/1', 'body'],
        ];
    }

    #[DataProvider('textFields')]
    public function test_invalid_utf8_is_a_bad_request(string $method, string $path, string $field): void
    {
        $this->actingAs(User::factory()->create());

        $this->{$method}($path, [$field => "kırık \xC3\x28 metin"])->assertStatus(400);
    }

    #[TestWith(['/ara?q[]=a'])]
    #[TestWith(['/ara?q=%FF%FE'])]
    #[TestWith(['/mesajlar/yeni?alici[]=a'])]
    #[TestWith(['/konu/yeni?kategori[]=a'])]
    #[TestWith(['/konu/1/x?slug[]=a'])]
    #[TestWith(['/yonetim/sikayetler?durum[]=a'])]
    #[TestWith(['/yonetim/uyeler?role[]=a'])]
    #[TestWith(['/yonetim/uyeler?q[]=a'])]
    #[TestWith(['/uye/%FF'])]
    public function test_malformed_query_strings_are_client_errors(string $url): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get($url)->assertStatus(400);
    }

    public function test_array_body_fields_are_a_bad_request(): void
    {
        $this->post('/register', ['username' => ['ayse']])->assertStatus(400);
    }

    public function test_huge_page_numbers_are_not_found(): void
    {
        $this->get('/?page=999999999999999999999')->assertNotFound();
        $this->get('/?page=9223372036854775807')->assertNotFound();
        $this->get('/?page=abc')->assertOk();
    }
}
