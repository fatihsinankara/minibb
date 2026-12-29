<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/ayarlar')->assertRedirect('/login');
        $this->post('/ayarlar/avatar')->assertRedirect('/login');
        $this->put('/user/profile-information')->assertRedirect('/login');
    }

    public function test_the_bio_can_change_but_the_username_cannot(): void
    {
        $user = User::factory()->create(['username' => 'ayse'])->fresh();

        $this->actingAs($user)->put('/user/profile-information', [
            'username' => 'baskasi', 'role' => 'admin', 'email' => $user->email, 'bio' => 'Merhaba',
        ])->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('ayse', $user->username);
        $this->assertSame('Merhaba', $user->bio);
        $this->assertFalse($user->isStaff());
        $this->assertTrue($user->hasVerifiedEmail());
    }

    public function test_a_new_address_needs_the_password_and_must_be_verified_again(): void
    {
        Notification::fake();
        $user = User::factory()->create()->fresh();

        $this->actingAs($user)->put('/user/profile-information', ['email' => 'yeni@example.com'])
            ->assertSessionHasErrorsIn('updateProfileInformation', 'current_password');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        $this->put('/user/profile-information', ['email' => 'Yeni@example.com', 'current_password' => 'password'])
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('yeni@example.com', $user->email);
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_banned_members_cannot_change_what_others_see(): void
    {
        $user = User::factory()->banned()->create(['bio' => 'Eski'])->fresh();

        $this->actingAs($user)->get('/ayarlar')->assertOk()->assertDontSee(route('account.avatar.update'));
        $this->put('/user/profile-information', ['email' => $user->email, 'bio' => 'Yeni'])->assertSessionHasNoErrors();
        $this->post('/ayarlar/avatar')->assertForbidden();

        $this->assertSame('Eski', $user->fresh()->bio);
    }

    public function test_changing_the_password_needs_the_current_one_and_ends_other_sessions(): void
    {
        $user = User::factory()->create()->fresh();
        $change = ['password' => 'yeni-bir-sifre', 'password_confirmation' => 'yeni-bir-sifre'];

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->get('/ayarlar')->assertOk();

        $this->put('/user/password', ['current_password' => 'yanlis', ...$change])
            ->assertSessionHasErrorsIn('updatePassword', 'current_password');
        $this->put('/user/password', ['current_password' => 'password', ...$change])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('yeni-bir-sifre', $user->fresh()->password));
        $this->get('/ayarlar')->assertOk();

        // The same change made from another browser.
        $user->fresh()->update(['password' => 'baska-bir-sifre']);
        $this->app['auth']->forgetGuards();
        $this->get('/ayarlar')->assertRedirect('/login');
    }

    public function test_activity_is_recorded_at_most_every_five_minutes(): void
    {
        $this->freezeSecond();
        $user = User::factory()->create(['updated_at' => now()->subDay()])->fresh();
        $start = now();

        $this->actingAs($user)->get('/ayarlar');
        $this->assertTrue($user->fresh()->last_active_at->equalTo($start));
        $this->assertTrue($user->fresh()->updated_at->equalTo($start->copy()->subDay()));

        $this->travel(4)->minutes();
        $this->actingAs($user->fresh())->get('/ayarlar');
        $this->assertTrue($user->fresh()->last_active_at->equalTo($start));

        $this->travel(2)->minutes();
        $this->actingAs($user->fresh())->get('/ayarlar');
        $this->assertTrue($user->fresh()->last_active_at->equalTo(now()));
    }

    public function test_activity_is_recorded_when_the_column_was_not_loaded(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->delete('/ayarlar/avatar');

        $this->assertNotNull($user->fresh()->last_active_at);
    }
}
