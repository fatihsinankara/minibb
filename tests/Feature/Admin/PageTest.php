<?php

namespace Tests\Feature\Admin;

use App\Models\Ad;
use App\Models\Category;
use App\Models\Report;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Forum\ForumTestCase;

class PageTest extends ForumTestCase
{
    /** @return array<string, array{string}> */
    public static function staff(): array
    {
        return ['moderator' => ['moderator'], 'admin' => ['admin']];
    }

    #[DataProvider('staff')]
    public function test_staff_pages_render(string $role): void
    {
        $target = User::factory()->create(['email' => 'gizli@example.com']);
        $target->forceFill(['avatar_path' => 'avatars/a.webp'])->save();
        $discussion = $this->discussion();
        $comment = $this->comment($discussion);
        Report::factory()->create(['reportable_id' => $discussion->id, 'reason' => 'Reklam yapıyor']);
        Report::factory()->create(['reportable_type' => 'comment', 'reportable_id' => $comment->id])
            ->forceFill(['resolved_at' => now(), 'resolved_by' => $target->id])->save();
        $comment->delete();
        $this->actingAs(User::factory()->{$role}()->create());

        $this->get('/yonetim')->assertOk()->assertSee('Deneme konusu')->assertSee('Reklam yapıyor')->assertSee(__('admin.new_members'));
        $this->get('/yonetim/sikayetler')->assertOk()->assertSee(__('admin.resolve'));
        $this->get('/yonetim/sikayetler?durum=cozulen')->assertOk()
            ->assertSee(__('admin.trashed'))->assertSee(route('comments.show', $comment));

        $list = $this->get('/yonetim/uyeler')->assertOk()->assertSee($target->username);
        $edit = $this->get("/yonetim/uyeler/{$target->username}/duzenle")->assertOk()
            ->assertSee(route('admin.users.ban', $target))->assertSee(__('admin.remove_avatar'));

        if ($role === 'admin') {
            $list->assertSee('gizli@example.com')->assertSee(route('admin.categories.index'))->assertSee(route('admin.ads.index'));
            $edit->assertSee('gizli@example.com')->assertSee(route('admin.users.role', $target));
        } else {
            $list->assertDontSee('gizli@example.com')->assertDontSee(route('admin.categories.index'))->assertDontSee(route('admin.ads.index'));
            $edit->assertDontSee('gizli@example.com')->assertDontSee(route('admin.users.role', $target));
        }
    }

    public function test_banned_member_page_offers_unban_and_protected_members_offer_nothing(): void
    {
        $banned = User::factory()->banned()->create();
        $admin = User::factory()->admin()->create();
        $this->actingAs(User::factory()->moderator()->create());

        $this->get("/yonetim/uyeler/{$banned->username}/duzenle")->assertOk()->assertSee(__('admin.unban'))->assertSee('Spam');
        $this->get("/yonetim/uyeler/{$admin->username}/duzenle")->assertOk()->assertSee(__('admin.cannot_ban'))
            ->assertDontSee(route('admin.users.ban', $admin));
        $this->get('/yonetim/uyeler?q=yokboyle')->assertOk()->assertSee(__('admin.no_users'));
    }

    public function test_admin_only_pages_render(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/yonetim/kategoriler')->assertOk()->assertSee(__('admin.no_categories'));
        $this->get('/yonetim/reklamlar')->assertOk()->assertSee(__('admin.no_ads'));
        $this->get('/yonetim')->assertOk()->assertSee(__('admin.no_open_reports'));

        $parent = Category::factory()->create(['name' => 'Ana bölüm']);
        $child = Category::factory()->create(['name' => 'Alt bölüm', 'parent_id' => $parent->id]);
        $ad = Ad::factory()->create(['name' => 'Sponsor A']);

        $this->get('/yonetim/kategoriler')->assertOk()->assertSeeInOrder(['Ana bölüm', 'Alt bölüm']);
        $this->get('/yonetim/kategoriler/yeni')->assertOk()->assertSee('name="parent_id"', false);
        $this->get("/yonetim/kategoriler/{$child->slug}/duzenle")->assertOk()->assertSee('value="Alt bölüm"', false);
        $this->get('/yonetim/reklamlar')->assertOk()->assertSee('Sponsor A');
        $this->get('/yonetim/reklamlar/yeni')->assertOk()->assertSee('multipart/form-data', false);
        $this->get("/yonetim/reklamlar/{$ad->id}/duzenle")->assertOk()->assertSee($ad->image_path);

        $this->from('/yonetim/kategoriler')->followingRedirects()->delete("/yonetim/kategoriler/{$parent->slug}")
            ->assertSee(__('admin.category_has_children'));
        $this->from('/yonetim/reklamlar/yeni')->followingRedirects()->post('/yonetim/reklamlar', ['name' => 'X'])
            ->assertSee('aria-invalid="true"', false);
    }

    public function test_member_sees_no_admin_links(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/mesajlar')->assertOk()->assertDontSee('/yonetim');
    }
}
