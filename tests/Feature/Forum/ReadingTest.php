<?php

namespace Tests\Feature\Forum;

use App\Actions\Forum\DeleteComment;
use App\Actions\Forum\DeleteDiscussion;
use App\Models\Category;
use App\Models\Discussion;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReadingTest extends ForumTestCase
{
    private function row(User $user, Discussion $discussion): Discussion
    {
        return Discussion::forListing($user->fresh())->findOrFail($discussion->id);
    }

    public function test_unread_state(): void
    {
        $reader = User::factory()->create();
        $discussion = $this->discussion();

        for ($i = 0; $i < 25; $i++) {
            $this->comment($discussion);
        }

        $row = $this->row($reader, $discussion);
        $this->assertSame([true, 0], [$row->is_new, $row->unread_count]);

        $this->actingAs($reader)->get($discussion->url())->assertOk();
        $row = $this->row($reader, $discussion);
        $this->assertSame([false, 5], [$row->is_new, $row->unread_count]);

        $this->get($discussion->url().'?page=2')->assertOk();
        $this->assertSame(0, $this->row($reader, $discussion)->unread_count);

        // Going back to page 1 does not lose progress.
        $this->get($discussion->url())->assertOk();
        $this->assertSame(0, $this->row($reader, $discussion)->unread_count);

        $this->travel(1)->minutes();
        $this->comment($discussion);
        $this->assertSame(1, $this->row($reader, $discussion)->unread_count);

        $this->travel(1)->minutes();
        $other = $this->discussion();
        $this->travel(1)->minutes();
        $this->post('/okundu')->assertRedirect();

        foreach ([$discussion, $other] as $item) {
            $row = $this->row($reader, $item);
            $this->assertSame([false, 0], [$row->is_new, $row->unread_count]);
        }
    }

    public function test_views_count_once_per_session_without_touching_updated_at(): void
    {
        $discussion = $this->discussion();
        $updated = $discussion->updated_at;
        $this->travel(1)->hours();

        $this->get($discussion->url())->assertOk();
        $this->get($discussion->url())->assertOk();

        $this->assertSame(1, $discussion->fresh()->views_count);
        $this->assertEquals($updated, $discussion->fresh()->updated_at);
    }

    public function test_canonical_redirect(): void
    {
        $discussion = $this->discussion();

        $this->get("/konu/{$discussion->id}")->assertStatus(302)->assertRedirect($discussion->url());
        $this->get("/konu/{$discussion->id}/yanlis?page=2")->assertStatus(302)->assertRedirect($discussion->url().'?page=2');
    }

    public function test_comment_permalink_and_deleted_content(): void
    {
        $discussion = $this->discussion();
        $comments = collect(range(1, 22))->map(fn () => $this->comment($discussion));
        app(DeleteComment::class)->handle($comments[0]);
        $staff = User::factory()->moderator()->create();

        $last = $comments[20];
        $this->get("/yorum/{$last->id}")->assertRedirect($discussion->url()."#yorum-{$last->id}");
        $this->get("/yorum/{$comments[21]->id}")->assertRedirect($discussion->url()."?page=2#yorum-{$comments[21]->id}");
        $this->get("/yorum/{$comments[0]->id}")->assertNotFound();
        $this->get($discussion->url())->assertViewHas('comments', fn ($c) => ! $c->contains($comments[0]));

        // Staff still see the deleted comment in place, so their pages differ.
        $this->actingAs($staff);
        $this->get("/yorum/{$last->id}")->assertRedirect($discussion->url()."?page=2#yorum-{$last->id}");
        $this->get($discussion->url())->assertViewHas('comments', fn ($c) => $c->first()->trashed());

        app(DeleteDiscussion::class)->handle($discussion);
        $this->get($discussion->url())->assertOk();

        $this->actingAs(User::factory()->create());
        $this->get($discussion->url())->assertNotFound();
        $this->get("/yorum/{$last->id}")->assertNotFound();
    }

    public function test_listing_order_contents_and_query_count(): void
    {
        $parent = Category::factory()->create();
        $child = Category::factory()->create(['parent_id' => $parent->id]);
        $pinned = $this->discussion(null, $parent);
        $pinned->forceFill(['pinned_at' => now()])->save();
        $this->travel(1)->minutes();
        $inChild = $this->discussion(null, $child);

        for ($i = 0; $i < 8; $i++) {
            $this->travel(1)->minutes();
            $this->comment($this->discussion());
        }

        $this->get('/')->assertViewHas('discussions', fn ($page) => $page->first()->is($pinned)
            && ! array_key_exists('body', $page->first()->getAttributes()));
        $this->get("/kategori/{$parent->slug}")->assertViewHas('discussions', fn ($page) => $page->modelKeys() === [$pinned->id, $inChild->id]);

        $this->actingAs(User::factory()->create());
        DB::enableQueryLog();
        $rows = Discussion::forListing(auth()->user())->pinnedFirst()->paginate(30);
        $rows->each(fn ($row) => [$row->user->username, $row->lastCommenter?->username, $row->category->name, $row->unread_count, $row->is_new]);

        // count, rows, authors, last commenters, categories
        $this->assertCount(5, DB::getQueryLog());
    }

    public function test_category_and_profile_pages(): void
    {
        $author = User::factory()->create();
        $category = Category::factory()->create();
        $kept = $this->discussion($author, $category);
        $this->comment($kept, $author);
        $this->travel(1)->minutes();
        $gone = $this->discussion($author, $category);
        $this->comment($gone, $author);
        app(DeleteDiscussion::class)->handle($gone);

        $this->get('/kategoriler')->assertOk()->assertViewHas('categories', fn ($c) => $c->first()->latestDiscussion->is($kept));
        $this->get("/uye/{$author->username}")->assertOk()->assertViewHas('discussions', fn ($d) => $d->count() === 1);
        $this->get("/uye/{$author->username}/konular")->assertOk()->assertViewHas('discussions', fn ($d) => $d->total() === 1);
        $this->get("/uye/{$author->username}/yorumlar")->assertOk()->assertViewHas('comments', fn ($c) => $c->total() === 1);
    }

    public function test_create_and_edit_forms(): void
    {
        $author = User::factory()->create();
        $discussion = $this->discussion($author);
        $comment = $this->comment($discussion, $author);
        $category = $discussion->category;
        $draft = $author->drafts()->create(['title' => 'Taslak', 'body' => 'Metin']);

        $this->actingAs($author);
        $this->get("/konu/yeni?kategori={$category->slug}&taslak={$draft->id}")->assertOk()
            ->assertViewHas('selected', $category->id)
            ->assertViewHas('draft', fn ($d) => $d->is($draft));
        $this->get("/konu/{$discussion->id}/duzenle")->assertOk()->assertViewHas('discussion');
        $this->get("/yorum/{$comment->id}/duzenle")->assertOk()->assertViewHas('comment');

        $this->post('/konu', ['title' => 'Taslaktan konu', 'body' => 'Metin', 'category_id' => $category->id, 'taslak' => $draft->id]);
        $this->assertDatabaseCount('drafts', 0);
    }
}
