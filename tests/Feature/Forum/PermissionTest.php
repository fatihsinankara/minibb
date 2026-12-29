<?php

namespace Tests\Feature\Forum;

use App\Models\Category;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;

class PermissionTest extends ForumTestCase
{
    /** @return array<string, array{string, int, int, int}> actor, then status of create, update, delete */
    public static function matrix(): array
    {
        return [
            'guest' => ['guest', 302, 302, 302],
            'unverified author' => ['unverified', 403, 403, 403],
            'banned author' => ['banned', 403, 403, 403],
            'other member' => ['member', 302, 403, 403],
            'author' => ['author', 302, 302, 403],
            'moderator' => ['moderator', 302, 302, 302],
            'admin' => ['admin', 302, 302, 302],
        ];
    }

    #[DataProvider('matrix')]
    public function test_discussion_writes(string $actor, int $create, int $update, int $delete): void
    {
        $author = match ($actor) {
            'unverified' => User::factory()->unverified()->create(),
            'banned' => User::factory()->banned()->create(),
            default => User::factory()->create(),
        };
        $category = Category::factory()->create();
        $discussion = $this->discussion($author, $category);
        $comment = $this->comment($discussion, $author);
        $data = ['title' => 'Yeni başlık', 'body' => 'Yeni metin', 'category_id' => $category->id];

        $user = match ($actor) {
            'guest' => null,
            'member' => User::factory()->create(),
            'moderator' => User::factory()->moderator()->create(),
            'admin' => User::factory()->admin()->create(),
            default => $author,
        };

        if ($user) {
            $this->actingAs($user);
        }

        $this->post('/konu', $data)->assertStatus($create);
        $this->post("/konu/{$discussion->id}/yorum", $data)->assertStatus($create);
        $this->put("/konu/{$discussion->id}", $data)->assertStatus($update);
        $this->put("/yorum/{$comment->id}", $data)->assertStatus($update);
        // A comment may be deleted by its author and staff; the discussion only by staff.
        $this->delete("/yorum/{$comment->id}")->assertStatus($actor === 'author' ? 302 : $delete);
        $this->delete("/konu/{$discussion->id}")->assertStatus($delete);
    }

    public function test_locked_discussion_is_closed_to_members(): void
    {
        $author = User::factory()->create();
        $discussion = $this->discussion($author);
        $comment = $this->comment($discussion, $author);
        $discussion->forceFill(['locked_at' => now()])->save();
        $data = ['title' => 'Yeni başlık', 'body' => 'Yeni metin'];

        $this->actingAs($author);
        $this->post("/konu/{$discussion->id}/yorum", $data)->assertForbidden();
        $this->put("/konu/{$discussion->id}", $data)->assertForbidden();
        $this->put("/yorum/{$comment->id}", $data)->assertForbidden();
        $this->delete("/yorum/{$comment->id}")->assertForbidden();
        $this->assertNotSoftDeleted($comment);

        $this->actingAs(User::factory()->moderator()->create());
        $this->post("/konu/{$discussion->id}/yorum", $data)->assertRedirect();
        $this->put("/yorum/{$comment->id}", $data)->assertRedirect();
        $this->assertNotNull($comment->fresh()->edited_at);
    }

    public function test_staff_only_category(): void
    {
        $category = Category::factory()->create(['is_staff_only' => true]);
        $data = ['title' => 'Duyuru başlığı', 'body' => 'Metin', 'category_id' => $category->id];

        $this->actingAs(User::factory()->create())->post('/konu', $data)->assertSessionHasErrors('category_id');
        $this->get('/konu/yeni')->assertOk()->assertViewHas('categories', fn ($c) => ! $c->contains($category));
        $this->assertDatabaseCount('discussions', 0);

        $this->actingAs(User::factory()->moderator()->create())->post('/konu', $data)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('discussions', 1);

        // Everyone may comment there.
        $discussion = $category->discussions()->first();
        $this->actingAs(User::factory()->create())
            ->post("/konu/{$discussion->id}/yorum", ['body' => 'Yorum'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('comments', 1);
    }

    public function test_validation_and_rate_limit(): void
    {
        $category = Category::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->post('/konu', ['title' => 'abc', 'body' => 'a', 'category_id' => 999])
            ->assertSessionHasErrors(['title', 'body', 'category_id']);

        $data = ['title' => 'Geçerli başlık', 'body' => 'Metin', 'category_id' => $category->id];

        for ($i = 0; $i < 5; $i++) {
            $this->post('/konu', $data)->assertSessionHasNoErrors();
        }

        $this->post('/konu', $data)->assertSessionHasErrors('body');
        $this->assertDatabaseCount('discussions', 5);

        $this->actingAs(User::factory()->moderator()->create());

        for ($i = 0; $i < 6; $i++) {
            $this->post('/konu', $data)->assertSessionHasNoErrors();
        }
    }

    public function test_preview(): void
    {
        $this->postJson('/onizleme', ['body' => '**a**'])->assertUnauthorized();
        $this->actingAs(User::factory()->create());

        $this->postJson('/onizleme', ['body' => '**a**'])->assertOk()->assertJson(['html' => '<p><strong>a</strong></p>']);
        $this->postJson('/onizleme', ['body' => ''])->assertOk()->assertJson(['html' => '']);

        for ($i = 0; $i < 58; $i++) {
            $this->postJson('/onizleme', ['body' => 'a'])->assertOk();
        }

        $this->postJson('/onizleme', ['body' => 'a'])->assertStatus(429);
    }
}
