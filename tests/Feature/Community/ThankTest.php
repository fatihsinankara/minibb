<?php

namespace Tests\Feature\Community;

use App\Actions\Forum\DeleteComment;
use App\Actions\Forum\DeleteDiscussion;
use App\Actions\Forum\RestoreComment;
use App\Actions\Forum\RestoreDiscussion;
use App\Actions\Forum\ThankContent;
use App\Actions\Forum\UnthankContent;
use App\Models\User;
use Tests\Feature\Forum\ForumTestCase;

class ThankTest extends ForumTestCase
{
    public function test_thanks_are_idempotent_and_follow_deletion(): void
    {
        [$author, $commenter, $fan] = User::factory(3)->create();
        $discussion = $this->discussion($author);
        $comment = $this->comment($discussion, $commenter);
        $url = "/konu/{$discussion->id}/tesekkur";

        $this->actingAs($fan)->postJson($url)->assertExactJson(['thanked' => true, 'count' => 1]);
        $this->postJson($url)->assertExactJson(['thanked' => true, 'count' => 1]);
        $this->post("/yorum/{$comment->id}/tesekkur")->assertRedirect("/yorum/{$comment->id}");
        $this->assertSame(1, $author->fresh()->thanks_received_count);
        $this->assertSame(1, $author->notifications()->where('type', 'thanks')->count());

        // No second notification after taking the thanks back.
        $this->deleteJson($url)->assertExactJson(['thanked' => false, 'count' => 0]);
        $this->deleteJson($url)->assertExactJson(['thanked' => false, 'count' => 0]);
        $this->assertSame(0, $author->fresh()->thanks_received_count);
        $this->postJson($url)->assertOk();
        $this->assertSame(1, $author->notifications()->where('type', 'thanks')->count());

        $received = fn () => [$author->fresh()->thanks_received_count, $commenter->fresh()->thanks_received_count];
        $check = function (array $expected) use ($received) {
            $this->assertSame($expected, $received());
            $this->artisan('forum:recount');
            $this->assertSame($expected, $received());
        };

        $check([1, 1]);
        app(DeleteComment::class)->handle($comment);
        $check([1, 0]);
        app(RestoreComment::class)->handle($comment);
        $check([1, 1]);
        app(DeleteDiscussion::class)->handle($discussion);
        $check([0, 0]);
        $this->postJson($url)->assertNotFound();
        $this->postJson("/yorum/{$comment->id}/tesekkur")->assertNotFound();
        app(DeleteComment::class)->handle($comment);
        $check([0, 0]);
        app(RestoreDiscussion::class)->handle($discussion);
        $check([1, 0]);
    }

    public function test_who_may_thank_and_report(): void
    {
        $author = User::factory()->create();
        $discussion = $this->discussion($author);
        $thank = "/konu/{$discussion->id}/tesekkur";
        $report = "/konu/{$discussion->id}/bildir";

        $this->post($thank)->assertRedirect('/login');

        foreach ([$author, User::factory()->unverified()->create(), User::factory()->banned()->create()] as $user) {
            $this->actingAs($user);
            $this->post($thank)->assertForbidden();
            $this->post($report, ['reason' => 'spam'])->assertForbidden();
        }

        $this->assertDatabaseCount('thanks', 0);
        $this->assertDatabaseCount('reports', 0);
    }

    public function test_actions_report_the_current_count(): void
    {
        $discussion = $this->discussion();
        [$a, $b] = User::factory(2)->create();

        $this->assertSame(1, app(ThankContent::class)->handle($a, $discussion));
        $this->assertSame(2, app(ThankContent::class)->handle($b, $discussion));
        $this->assertSame(1, app(UnthankContent::class)->handle($a, $discussion));
    }

    public function test_reports(): void
    {
        $discussion = $this->discussion();
        $comment = $this->comment($discussion);
        $this->actingAs(User::factory()->create());

        $this->post("/konu/{$discussion->id}/bildir", ['reason' => 'ab'])->assertSessionHasErrors('reason');
        $this->postJson("/konu/{$discussion->id}/bildir", ['reason' => 'spam'])->assertExactJson(['reported' => true]);
        $this->post("/konu/{$discussion->id}/bildir", ['reason' => 'spam'])->assertSessionHasErrors('reason');
        $this->post("/yorum/{$comment->id}/bildir", ['reason' => 'spam'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('reports', 2);
    }

    public function test_report_rate_limit(): void
    {
        $discussions = collect(range(1, 6))->map(fn () => $this->discussion());
        $this->actingAs(User::factory()->create());

        foreach ($discussions->take(5) as $discussion) {
            $this->post("/konu/{$discussion->id}/bildir", ['reason' => 'spam'])->assertSessionHasNoErrors();
        }

        $this->post("/konu/{$discussions[5]->id}/bildir", ['reason' => 'spam'])->assertSessionHasErrors('reason');
    }
}
