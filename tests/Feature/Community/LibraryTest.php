<?php

namespace Tests\Feature\Community;

use App\Actions\Forum\DeleteDiscussion;
use App\Models\Draft;
use App\Models\User;
use Tests\Feature\Forum\ForumTestCase;

class LibraryTest extends ForumTestCase
{
    public function test_bookmarks(): void
    {
        $discussion = $this->discussion();
        $url = "/konu/{$discussion->id}/yer-imi";
        $this->actingAs(User::factory()->unverified()->create());

        $this->postJson($url)->assertExactJson(['bookmarked' => true]);
        $this->post($url)->assertRedirect($discussion->url());
        $this->assertDatabaseCount('bookmarks', 1);
        $this->get('/yer-imleri')->assertViewHas('discussions', fn ($page) => $page->total() === 1);

        $this->deleteJson($url)->assertExactJson(['bookmarked' => false]);
        $this->assertDatabaseCount('bookmarks', 0);
    }

    public function test_drafts(): void
    {
        $user = User::factory()->create();
        $discussion = $this->discussion();
        $this->actingAs($user);

        $this->postJson('/taslaklar', ['category_id' => $discussion->category_id])->assertUnprocessable();
        $id = $this->postJson('/taslaklar', ['body' => 'a', 'discussion_id' => $discussion->id])->assertCreated()->json('id');
        $this->putJson("/taslaklar/{$id}", ['body' => 'daha uzun', 'discussion_id' => $discussion->id])->assertExactJson(['id' => $id]);
        $this->get($discussion->url()."?taslak={$id}")->assertViewHas('draft', fn ($draft) => $draft->id === $id);
        $this->get('/taslaklar')->assertViewHas('drafts', fn ($drafts) => $drafts->count() === 1);

        $this->actingAs(User::factory()->create());
        $this->put("/taslaklar/{$id}", ['body' => 'x'])->assertNotFound();
        $this->delete("/taslaklar/{$id}")->assertNotFound();

        // Publishing the comment removes its draft.
        $this->actingAs($user)->post("/konu/{$discussion->id}/yorum", ['body' => 'Yayınlandı', 'taslak' => $id]);
        $this->assertDatabaseCount('drafts', 0);

        for ($i = 0; $i < 50; $i++) {
            (new Draft(['title' => "T{$i}"]))->user()->associate($user)->save();
        }

        $this->postJson('/taslaklar', ['title' => 'fazla'])->assertUnprocessable();
    }

    public function test_search(): void
    {
        $visible = $this->discussion();
        $visible->update(['body' => 'WireGuard %50 <b>ayarı</b>']);
        $this->comment($visible);
        $gone = $this->discussion();
        $this->comment($gone);
        app(DeleteDiscussion::class)->handle($gone);

        $this->get('/ara?q=wireguard')->assertViewHas('results', fn ($r) => $r->total() === 1
            && str_contains($r->first()->excerpt, '<b>ayarı</b>'));
        $this->get('/ara?q=Yanıt&tur=yorum')->assertViewHas('results', fn ($r) => $r->total() === 1);
        $this->get('/ara?q='.urlencode('+-*%"'))->assertOk()->assertViewHas('results', null);
        $this->get('/ara?q=a')->assertOk()->assertViewHas('results', null);
        $this->get('/ara?q=w_reguard')->assertViewHas('results', fn ($r) => $r->total() === 0);
    }

    public function test_search_is_throttled(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->get('/ara')->assertOk();
        }

        $this->get('/ara')->assertStatus(429);
    }

    public function test_leaderboard(): void
    {
        $first = User::factory()->create();
        $tied = User::factory()->create();
        User::factory()->create();
        $banned = User::factory()->banned()->create();
        $first->forceFill(['thanks_received_count' => 3])->save();
        $tied->forceFill(['thanks_received_count' => 3])->save();
        $banned->forceFill(['thanks_received_count' => 9])->save();

        $this->get('/liderler')->assertViewHas('users', fn ($users) => $users->modelKeys() === [$first->id, $tied->id]
            && $users->pluck('rank')->all() === [1, 1]);
    }
}
