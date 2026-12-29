<?php

namespace Tests\Feature\Forum;

use App\Actions\Forum\CreateComment;
use App\Actions\Forum\CreateDiscussion;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Discussion;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

abstract class ForumTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Lowest priority: empty stubs stand in only for views that do not exist yet.
        View::addLocation(__DIR__.'/views');
        $this->withoutVite();
    }

    /** Sign in with the row as loaded from the database, like a real request. */
    public function actingAs(Authenticatable $user, $guard = null)
    {
        return parent::actingAs($user->fresh(), $guard);
    }

    protected function discussion(?User $user = null, ?Category $category = null): Discussion
    {
        return app(CreateDiscussion::class)->handle(
            $user ?? User::factory()->create(),
            $category ?? Category::factory()->create(),
            ['title' => 'Deneme konusu', 'body' => 'Merhaba'],
        )->refresh();
    }

    protected function comment(Discussion $discussion, ?User $user = null): Comment
    {
        return app(CreateComment::class)->handle($user ?? User::factory()->create(), $discussion, ['body' => 'Yanıt']);
    }
}
