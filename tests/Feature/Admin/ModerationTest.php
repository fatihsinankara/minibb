<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Report;
use App\Models\User;
use Tests\Feature\Forum\ForumTestCase;

class ModerationTest extends ForumTestCase
{
    private User $moderator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->moderator = User::factory()->moderator()->create());
    }

    public function test_pin_lock_move_and_restore(): void
    {
        $discussion = $this->discussion();
        $comment = $this->comment($discussion);
        $target = Category::factory()->create();
        $base = "/yonetim/konu/{$discussion->id}";

        $this->post("$base/sabitle");
        $this->post("$base/kilit");
        $this->assertTrue($discussion->refresh()->isPinned() && $discussion->isLocked());
        $this->delete("$base/sabitle");
        $this->delete("$base/kilit");
        $this->assertFalse($discussion->refresh()->isPinned() || $discussion->isLocked());

        $this->put("$base/tasi", ['category_id' => $target->id])->assertSessionHasNoErrors();
        $this->assertSame(1, $target->refresh()->discussions_count);

        $this->delete("/yorum/{$comment->id}");
        $this->post("/yonetim/yorum/{$comment->id}/geri-al")->assertRedirect();
        $this->assertNotSoftDeleted($comment);
        $this->assertSame(1, $target->refresh()->comments_count);

        $this->delete("/konu/{$discussion->id}");
        $this->post("$base/geri-al")->assertRedirect();
        $this->assertNotSoftDeleted($discussion);
        $this->assertSame(1, $target->refresh()->discussions_count);
    }

    public function test_reports_with_trashed_content(): void
    {
        $discussion = $this->discussion();
        $comment = $this->comment($discussion);
        $onDiscussion = Report::factory()->create(['reportable_id' => $discussion->id]);
        $onComment = Report::factory()->create(['reportable_type' => 'comment', 'reportable_id' => $comment->id]);
        $comment->delete();
        $discussion->delete();

        $this->get('/yonetim/sikayetler')->assertViewHas('reports', fn ($reports) => $reports->count() === 2
            && $reports->every(fn (Report $report) => $report->reportable?->trashed()
                && $report->reportable->user !== null && $report->url() !== null));
        $this->get('/yonetim')->assertViewHas('openReportsCount', 2);

        $this->post("/yonetim/sikayetler/{$onComment->id}/coz")->assertRedirect();
        $this->assertSame($this->moderator->id, $onComment->refresh()->resolved_by);
        $this->get('/yonetim/sikayetler')->assertViewHas('reports', fn ($reports) => $reports->modelKeys() === [$onDiscussion->id]);
        $this->get('/yonetim/sikayetler?durum=cozulen')->assertViewHas('reports', fn ($reports) => $reports->modelKeys() === [$onComment->id]);
    }
}
