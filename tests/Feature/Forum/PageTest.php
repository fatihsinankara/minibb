<?php

namespace Tests\Feature\Forum;

use App\Models\Category;
use App\Models\Discussion;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;

class PageTest extends ForumTestCase
{
    /** @return array<string, array{?string}> */
    public static function visitors(): array
    {
        return ['guest' => [null], 'member' => ['member'], 'moderator' => ['moderator'], 'banned' => ['banned']];
    }

    private function visitAs(?string $kind): ?User
    {
        if ($kind === null) {
            return null;
        }

        $user = $kind === 'member' ? User::factory()->create() : User::factory()->{$kind}()->create();
        $this->actingAs($user);

        return $user;
    }

    #[DataProvider('visitors')]
    public function test_public_pages_render_for_everyone(?string $kind): void
    {
        $parent = Category::factory()->create(['name' => 'Sunucular']);
        $child = Category::factory()->create(['name' => 'Sanal sunucular', 'parent_id' => $parent->id]);
        $author = User::factory()->create(['email' => 'gizli@example.com']);
        $discussion = $this->discussion($author, $child);
        $comment = $this->comment($discussion, $author);
        $this->comment($discussion);
        $this->visitAs($kind);

        $pages = [
            '/' => 'Deneme konusu',
            '/kategoriler' => 'Sanal sunucular',
            route('categories.show', $parent) => 'Deneme konusu',
            route('categories.show', $child) => 'Sunucular',
            $discussion->url() => "yorum-{$comment->id}",
            route('users.show', $author) => 'Deneme konusu',
            route('users.discussions', $author) => 'Deneme konusu',
            route('users.comments', $author) => 'Yanıt',
            '/ara' => __('community.search_start'),
            '/ara?q=Deneme' => __('community.results', ['count' => 1]),
            '/ara?q=Yan%C4%B1t&tur=yorum' => 'Deneme konusu',
            '/ara?q=a' => __('community.search_start'),
            '/ara?q=bulunmaz' => __('community.no_results'),
            '/liderler' => __('community.no_leaders'),
        ];

        foreach ($pages as $url => $text) {
            $this->get($url)->assertOk()->assertSee($text)->assertDontSee('gizli@example.com');
        }
    }

    #[TestWith(['member'])]
    #[TestWith(['moderator'])]
    #[TestWith(['banned'])]
    public function test_own_pages_render_empty_and_filled(string $kind): void
    {
        $user = $this->visitAs($kind);
        $empty = [
            '/yer-imleri' => __('community.no_bookmarks'),
            '/bildirimler' => __('community.no_notifications'),
            '/taslaklar' => __('community.no_drafts'),
        ];

        foreach ($empty as $url => $text) {
            $this->get($url)->assertOk()->assertSee($text);
        }

        $discussion = $this->discussion();
        $gone = $this->discussion();
        $user->bookmarkedDiscussions()->attach($discussion);
        $user->drafts()->create(['title' => 'Yarım başlık']);
        $user->drafts()->create(['body' => 'Yarım yorum', 'discussion_id' => $discussion->id]);
        $user->drafts()->create(['body' => 'Sahipsiz yorum', 'discussion_id' => $gone->id]);
        $gone->delete();

        $this->get('/yer-imleri')->assertOk()->assertSee('Deneme konusu');
        $this->get('/taslaklar')->assertOk()->assertSee('Yarım başlık')->assertSee('Yarım yorum')
            ->assertSee(__('community.draft_target_gone'));
    }

    public function test_notifications_link_to_what_happened(): void
    {
        $author = User::factory()->create();
        $discussion = $this->discussion($author);
        $comment = $this->comment($discussion);
        $this->comment($discussion)->delete();

        $this->actingAs($author);
        $this->get('/bildirimler')->assertOk()
            ->assertSee(__('community.notification.reply', ['actor' => $comment->user->username]))
            ->assertSee(route('notifications.show', $author->notifications->firstWhere('data.comment_id', $comment->id)->id))
            ->assertSee(__('community.target_gone'))
            ->assertSee(route('notifications.read-all'));
    }

    public function test_readers_are_offered_only_what_they_may_do(): void
    {
        $author = User::factory()->create();
        $discussion = $this->discussion($author);
        $comment = $this->comment($discussion, $author);
        $actions = [
            'thank' => route('comments.thanks.store', $comment),
            'report' => route('comments.reports.store', $comment),
            'edit' => route('comments.edit', $comment),
            'reply' => route('comments.store', $discussion),
            'manage' => route('admin.discussions.pin', $discussion),
        ];
        $allowed = [
            'guest' => [null, []],
            'author' => [$author, ['edit', 'reply']],
            'member' => [User::factory()->create(), ['thank', 'report', 'reply']],
            'unverified' => [User::factory()->unverified()->create(), []],
            'banned' => [User::factory()->banned()->create(), []],
            'moderator' => [User::factory()->moderator()->create(), ['thank', 'report', 'edit', 'reply', 'manage']],
        ];

        foreach ($allowed as [$user, $names]) {
            if ($user) {
                $this->actingAs($user);
            }

            $page = $this->get($discussion->url())->assertOk();

            foreach ($actions as $name => $url) {
                in_array($name, $names, true)
                    ? $page->assertSee('"'.$url.'"', false)
                    : $page->assertDontSee('"'.$url.'"', false);
            }
        }
    }

    public function test_a_locked_discussion_says_so_and_takes_replies_from_staff_only(): void
    {
        $discussion = $this->discussion();
        $discussion->forceFill(['locked_at' => now(), 'pinned_at' => now()])->save();

        $this->actingAs(User::factory()->create());
        $this->get('/')->assertSee(__('forum.locked_tag'))->assertSee(__('forum.pinned'));
        $this->get($discussion->url())->assertSee(__('forum.locked'))->assertDontSee(__('forum.send_comment'));

        $this->actingAs(User::factory()->moderator()->create());
        $this->get($discussion->url())->assertSee(__('forum.send_comment'))->assertSee(route('admin.discussions.unlock', $discussion));
    }

    public function test_staff_see_deleted_posts_with_a_way_back(): void
    {
        $discussion = $this->discussion();
        $comment = $this->comment($discussion);
        $comment->delete();

        $this->get($discussion->url())->assertDontSee("yorum-{$comment->id}");

        $this->actingAs(User::factory()->moderator()->create());
        $this->get($discussion->url())->assertSee(route('admin.comments.restore', $comment));

        $discussion->delete();
        $this->get($discussion->url())->assertOk()
            ->assertSee(__('forum.discussion_is_deleted'))->assertSee(route('admin.discussions.restore', $discussion));
    }

    public function test_writing_pages_render_and_carry_the_draft(): void
    {
        $open = Category::factory()->create(['name' => 'Genel']);
        $staffOnly = Category::factory()->create(['name' => 'Duyurular', 'is_staff_only' => true]);
        Category::factory()->create(['name' => 'Bakım', 'parent_id' => $staffOnly->id]);
        $user = User::factory()->create();
        $discussion = $this->discussion($user, $open);
        $comment = $this->comment($discussion, $user);
        $draft = $user->drafts()->create(['title' => 'Yarım başlık', 'body' => 'Yarım mesaj', 'category_id' => $open->id]);
        $reply = $user->drafts()->create(['body' => 'Yarım yorum', 'discussion_id' => $discussion->id]);
        $this->actingAs($user);

        $this->get("/konu/yeni?taslak={$draft->id}")->assertOk()
            ->assertSee('value="Yarım başlık"', false)->assertSee('Yarım mesaj')
            ->assertSee('name="taslak" x-ref="draft" value="'.$draft->id.'"', false)
            ->assertSee('<option value="'.$staffOnly->id.'"  disabled>', false);
        $this->get("{$discussion->url()}?taslak={$reply->id}")->assertOk()->assertSee('Yarım yorum');
        $this->get(route('discussions.edit', $discussion))->assertOk()->assertSee('Merhaba');
        $this->get(route('comments.edit', $comment))->assertOk()->assertSee('Yanıt');
    }

    public function test_user_text_is_escaped_everywhere(): void
    {
        $script = '<script>alert(1)</script>';
        $author = User::factory()->create(['bio' => $script]);
        $discussion = $this->discussion($author);
        $discussion->forceFill(['title' => "Deneme {$script}", 'body' => "Deneme {$script}"])->save();
        $author->drafts()->create(['title' => $script, 'body' => $script]);
        $this->actingAs($author);

        foreach (['/', '/kategoriler', $discussion->fresh()->url(), "/uye/{$author->username}", '/ara?q=Deneme', '/taslaklar'] as $url) {
            $this->get($url)->assertOk()->assertDontSee($script, false);
        }
    }

    public function test_the_list_links_unread_comments_to_the_first_unread_one(): void
    {
        $reader = User::factory()->create();
        $discussion = $this->discussion();
        $this->actingAs($reader)->get($discussion->url());

        for ($number = 0; $number < 21; $number++) {
            $comment = $this->comment($discussion->fresh(), $discussion->user);
        }

        $this->get('/')->assertSee(__('forum.unread', ['count' => 21]))
            ->assertSee($discussion->url().'#s1"', false)
            ->assertSee($discussion->url().'?page=2#s21"', false);
        $this->get($discussion->url().'?page=2')->assertSee('id="s21"', false)->assertSee("yorum-{$comment->id}");
        $this->assertSame(21, Discussion::sole()->comments_count);
    }
}
