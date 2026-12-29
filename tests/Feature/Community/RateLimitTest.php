<?php

namespace Tests\Feature\Community;

use App\Models\User;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Feature\Forum\ForumTestCase;

class RateLimitTest extends ForumTestCase
{
    public function test_edits_are_limited_together(): void
    {
        $author = User::factory()->create();
        $discussion = $this->discussion($author);
        $comment = $this->comment($discussion, $author);
        $data = ['title' => 'Yeni başlık', 'body' => 'Yeni metin'];
        $this->actingAs($author);

        for ($i = 0; $i < 10; $i++) {
            $this->putJson("/konu/{$discussion->id}", $data)->assertRedirect();
            $this->putJson("/yorum/{$comment->id}", $data)->assertRedirect();
        }

        $this->putJson("/konu/{$discussion->id}", $data)->assertStatus(429)->assertJsonValidationErrors('body');
        $this->putJson("/yorum/{$comment->id}", $data)->assertStatus(429)->assertJsonValidationErrors('body');
    }

    #[TestWith(['thanks'])]
    #[TestWith(['bookmarks'])]
    #[TestWith(['drafts'])]
    public function test_quick_actions_are_limited_to_sixty_a_minute(string $action): void
    {
        $discussion = $this->discussion();
        $this->actingAs(User::factory()->create());

        [$method, $url, $data] = match ($action) {
            'thanks' => ['postJson', "/konu/{$discussion->id}/tesekkur", []],
            'bookmarks' => ['postJson', "/konu/{$discussion->id}/yer-imi", []],
            'drafts' => ['deleteJson', '/taslaklar/999', []],
        };

        for ($i = 0; $i < 60; $i++) {
            $this->assertNotSame(429, $this->{$method}($url, $data)->status());
        }

        $this->{$method}($url, $data)->assertStatus(429)->assertJsonStructure(['message']);
    }
}
