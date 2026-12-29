<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Forum\ForumTestCase;

class UserTest extends ForumTestCase
{
    public function test_moderator_cannot_see_or_search_emails(): void
    {
        $target = User::factory()->create(['email' => 'gizli@example.com']);
        $this->actingAs(User::factory()->moderator()->create());

        $this->get('/yonetim/uyeler?q=gizli')->assertViewHas('showEmail', false)
            ->assertViewHas('users', fn ($users) => $users->isEmpty());
        $this->get("/yonetim/uyeler?q={$target->username}")->assertViewHas('users', fn ($users) => $users->count() === 1
            && ! array_key_exists('email', $users->first()->getAttributes()));
        $this->get("/yonetim/uyeler/{$target->username}/duzenle")
            ->assertViewHas('user', fn (User $user) => ! array_key_exists('email', $user->getAttributes()));
    }

    public function test_admin_searches_by_email_and_filters(): void
    {
        User::factory()->create(['email' => 'gizli@example.com']);
        $banned = User::factory()->banned()->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/yonetim/uyeler?q=gizli')->assertViewHas('users', fn ($users) => $users->count() === 1);
        $this->get('/yonetim/uyeler?q=%25')->assertViewHas('users', fn ($users) => $users->isEmpty());
        $this->get('/yonetim/uyeler?banned=1')->assertViewHas('users', fn ($users) => $users->pluck('id')->all() === [$banned->id]);
        $this->get('/yonetim/uyeler?role=admin')->assertViewHas('users', fn ($users) => $users->count() === 1);
    }

    public function test_who_can_ban_whom(): void
    {
        $admin = User::factory()->admin()->create();
        $moderator = User::factory()->moderator()->create();
        $colleague = User::factory()->moderator()->create();
        $member = User::factory()->create();
        $ban = fn (User $target) => $this->post("/yonetim/uyeler/{$target->username}/yasak", ['reason' => 'Spam']);

        $this->actingAs($moderator);
        $ban($moderator)->assertForbidden();
        $ban($colleague)->assertForbidden();
        $ban($admin)->assertForbidden();
        $this->post("/yonetim/uyeler/{$member->username}/yasak")->assertSessionHasErrors('reason');
        $ban($member)->assertRedirect();
        $this->assertTrue($member->refresh()->isBanned());
        $this->delete("/yonetim/uyeler/{$member->username}/yasak")->assertRedirect();
        $this->assertFalse($member->refresh()->isBanned());

        $this->actingAs($admin);
        $ban($admin)->assertForbidden();
        $ban(User::factory()->admin()->create())->assertForbidden();
        $ban($colleague)->assertRedirect();
        $this->put("/yonetim/uyeler/{$colleague->username}/rol", ['role' => 'admin'])->assertSessionHasErrors('role');
    }

    public function test_roles(): void
    {
        $admin = User::factory()->admin()->create();
        $other = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->put("/yonetim/uyeler/{$admin->username}/rol", ['role' => 'member'])->assertForbidden();
        $this->put("/yonetim/uyeler/{$other->username}/rol", ['role' => 'kral'])->assertSessionHasErrors('role');
        $this->put("/yonetim/uyeler/{$other->username}/rol", ['role' => 'member'])->assertSessionHasNoErrors();
        $this->assertSame(Role::Member, $other->refresh()->role);
        $this->assertSame(Role::Admin, $admin->refresh()->role);
    }

    public function test_avatar_removal(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('avatars/a.webp', 'x');
        $target = User::factory()->create();
        $target->forceFill(['avatar_path' => 'avatars/a.webp'])->save();
        $this->actingAs(User::factory()->moderator()->create());

        $this->delete("/yonetim/uyeler/{$target->username}/avatar")->assertRedirect();

        $this->assertNull($target->refresh()->avatar_path);
        Storage::disk('public')->assertMissing('avatars/a.webp');
    }
}
