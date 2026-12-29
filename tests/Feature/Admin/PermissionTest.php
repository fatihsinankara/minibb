<?php

namespace Tests\Feature\Admin;

use App\Models\Ad;
use App\Models\Category;
use App\Models\Report;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Forum\ForumTestCase;

class PermissionTest extends ForumTestCase
{
    /** @return array<string, array{string|null, int, int}> actor, then status of staff pages and admin pages */
    public static function matrix(): array
    {
        return [
            'guest' => [null, 302, 302],
            'member' => ['member', 403, 403],
            'unverified admin' => ['unverified', 403, 403],
            'banned moderator' => ['banned', 403, 403],
            'moderator' => ['moderator', 200, 403],
            'admin' => ['admin', 200, 200],
        ];
    }

    #[DataProvider('matrix')]
    public function test_pages(?string $actor, int $staff, int $admin): void
    {
        $category = Category::factory()->create();
        $ad = Ad::factory()->create();
        $target = User::factory()->create();

        if ($actor !== null) {
            $this->actingAs(match ($actor) {
                'member' => User::factory()->create(),
                'unverified' => User::factory()->admin()->unverified()->create(),
                'banned' => User::factory()->moderator()->banned()->create(),
                'moderator' => User::factory()->moderator()->create(),
                'admin' => User::factory()->admin()->create(),
            });
        }

        foreach (['/yonetim', '/yonetim/uyeler', "/yonetim/uyeler/{$target->username}/duzenle", '/yonetim/sikayetler'] as $url) {
            $this->get($url)->assertStatus($staff);
        }

        foreach ([
            '/yonetim/kategoriler', '/yonetim/kategoriler/yeni', "/yonetim/kategoriler/{$category->slug}/duzenle",
            '/yonetim/reklamlar', '/yonetim/reklamlar/yeni', "/yonetim/reklamlar/{$ad->id}/duzenle",
        ] as $url) {
            $this->get($url)->assertStatus($admin);
        }
    }

    #[DataProvider('matrix')]
    public function test_writes(?string $actor, int $staff, int $admin): void
    {
        $discussion = $this->discussion();
        $comment = $this->comment($discussion);
        $report = Report::factory()->create(['reportable_id' => $discussion->id]);
        $target = User::factory()->create();
        $category = Category::factory()->create();
        $ad = Ad::factory()->create();

        if ($actor !== null) {
            $this->actingAs(match ($actor) {
                'member' => User::factory()->create(),
                'unverified' => User::factory()->admin()->unverified()->create(),
                'banned' => User::factory()->moderator()->banned()->create(),
                'moderator' => User::factory()->moderator()->create(),
                'admin' => User::factory()->admin()->create(),
            });
        }

        $allowed = fn (int $status) => $status === 200 ? 302 : $status;
        $base = "/yonetim/konu/{$discussion->id}";

        $this->post("$base/sabitle")->assertStatus($allowed($staff));
        $this->delete("$base/sabitle")->assertStatus($allowed($staff));
        $this->post("$base/kilit")->assertStatus($allowed($staff));
        $this->delete("$base/kilit")->assertStatus($allowed($staff));
        $this->put("$base/tasi", ['category_id' => $category->id])->assertStatus($allowed($staff));
        $this->post("$base/geri-al")->assertStatus($allowed($staff));
        $this->post("/yonetim/yorum/{$comment->id}/geri-al")->assertStatus($allowed($staff));
        $this->post("/yonetim/sikayetler/{$report->id}/coz")->assertStatus($allowed($staff));
        $this->post("/yonetim/uyeler/{$target->username}/yasak", ['reason' => 'Spam'])->assertStatus($allowed($staff));
        $this->delete("/yonetim/uyeler/{$target->username}/yasak")->assertStatus($allowed($staff));
        $this->delete("/yonetim/uyeler/{$target->username}/avatar")->assertStatus($allowed($staff));
        $this->put("/yonetim/uyeler/{$target->username}/rol", ['role' => 'moderator'])->assertStatus($allowed($admin));
        $this->post('/yonetim/kategoriler', ['name' => 'Yeni'])->assertStatus($allowed($admin));
        $this->put("/yonetim/kategoriler/{$category->slug}", ['name' => 'Başka'])->assertStatus($allowed($admin));
        $this->post('/yonetim/reklamlar', [])->assertStatus($allowed($admin));
        $this->put("/yonetim/reklamlar/{$ad->id}", [])->assertStatus($allowed($admin));
        $this->delete("/yonetim/reklamlar/{$ad->id}")->assertStatus($allowed($admin));
    }
}
