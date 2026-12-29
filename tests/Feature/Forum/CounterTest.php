<?php

namespace Tests\Feature\Forum;

use App\Actions\Forum\DeleteComment;
use App\Actions\Forum\DeleteDiscussion;
use App\Actions\Forum\MoveDiscussion;
use App\Actions\Forum\RestoreComment;
use App\Actions\Forum\RestoreDiscussion;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\DB;

class CounterTest extends ForumTestCase
{
    /** The incrementally kept counters must equal a full recount. */
    private function assertCountersMatchRecount(): void
    {
        $snapshot = fn () => json_encode([
            DB::table('users')->orderBy('id')->get(['id', 'discussions_count', 'comments_count']),
            DB::table('categories')->orderBy('id')->get(['id', 'discussions_count', 'comments_count']),
            DB::table('discussions')->orderBy('id')->get(['id', 'comments_count', 'last_commenter_id', 'last_activity_at']),
        ]);
        $kept = $snapshot();
        $this->artisan('forum:recount')->assertSuccessful();

        $this->assertSame($snapshot(), $kept);
    }

    public function test_create_delete_restore_and_move(): void
    {
        [$author, $a, $b] = User::factory(3)->create();
        $from = Category::factory()->create();
        $to = Category::factory()->create();

        $discussion = $this->discussion($author, $from);
        $this->travel(1)->minutes();
        $first = $this->comment($discussion, $a);
        $this->travel(1)->minutes();
        $second = $this->comment($discussion, $b);
        $this->assertSame([1, 2], [$from->fresh()->discussions_count, $from->fresh()->comments_count]);
        $this->assertCountersMatchRecount();

        // Deleting the last comment moves the summary back to the one before it.
        app(DeleteComment::class)->handle($second);
        app(DeleteComment::class)->handle($second);
        $this->assertSame($a->id, $discussion->fresh()->last_commenter_id);
        $this->assertEquals($first->created_at->timestamp, $discussion->fresh()->last_activity_at->timestamp);
        $this->assertSame(1, $from->fresh()->comments_count);
        $this->assertCountersMatchRecount();

        app(MoveDiscussion::class)->handle($discussion, $to);
        $this->assertSame([0, 0], [$from->fresh()->discussions_count, $from->fresh()->comments_count]);
        $this->assertSame([1, 1], [$to->fresh()->discussions_count, $to->fresh()->comments_count]);
        $this->assertCountersMatchRecount();

        app(DeleteDiscussion::class)->handle($discussion);
        app(DeleteDiscussion::class)->handle($discussion);
        $this->assertSame(0, $a->fresh()->comments_count);
        $this->assertSame(0, $author->fresh()->discussions_count);
        $this->assertCountersMatchRecount();

        // Comment changes inside a trashed discussion must not touch the totals.
        app(RestoreComment::class)->handle($second);
        app(DeleteComment::class)->handle($first);
        app(MoveDiscussion::class)->handle($discussion, $from);
        $this->assertCountersMatchRecount();

        app(RestoreDiscussion::class)->handle($discussion);
        app(RestoreDiscussion::class)->handle($discussion);
        $this->assertSame([1, 1], [$from->fresh()->discussions_count, $from->fresh()->comments_count]);
        $this->assertSame([0, 1], [$a->fresh()->comments_count, $b->fresh()->comments_count]);
        $this->assertCountersMatchRecount();

        app(DeleteComment::class)->handle($second);
        $this->assertNull($discussion->fresh()->last_commenter_id);
        $this->assertCountersMatchRecount();
    }

    public function test_make_admin(): void
    {
        $user = User::factory()->create();

        $this->artisan('forum:make-admin', ['username' => $user->username])->assertSuccessful();
        $this->assertTrue($user->fresh()->isAdmin());
        $this->artisan('forum:make-admin', ['username' => 'yok'])->assertFailed();
    }

    public function test_a_banned_user_cannot_be_made_admin(): void
    {
        $user = User::factory()->banned()->create();

        $this->artisan('forum:make-admin', ['username' => $user->username])
            ->expectsOutputToContain('is banned')
            ->assertFailed();
        $this->assertFalse($user->fresh()->isAdmin());
    }

    public function test_seeders_add_demo_content_once(): void
    {
        $this->seed(CategorySeeder::class);
        $categories = Category::count();
        $this->seed(CategorySeeder::class);
        $this->assertSame($categories, Category::count());

        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);
        $this->assertDatabaseCount('users', 25);
        $this->assertDatabaseCount('discussions', 80);
        $this->assertDatabaseCount('comments', 600);
        $this->assertCountersMatchRecount();
    }
}
