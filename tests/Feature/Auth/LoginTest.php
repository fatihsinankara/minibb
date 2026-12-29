<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['ayse@example.com'])]
    #[TestWith(['AYSE@example.com'])]
    #[TestWith(['Ayse_42'])]
    #[TestWith(['ayse_42'])]
    public function test_members_log_in_with_email_or_username(string $login): void
    {
        $user = User::factory()->create(['username' => 'Ayse_42', 'email' => 'ayse@example.com']);

        $this->get('/login')->assertOk();
        $this->post('/login', ['email' => $login, 'password' => 'password'])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
    }

    public function test_a_wrong_password_is_refused(): void
    {
        User::factory()->create(['username' => 'ayse']);

        $this->post('/login', ['email' => 'ayse', 'password' => 'yanlis'])
            ->assertSessionHasErrors(['email' => __('auth.failed')]);

        $this->assertGuest();
    }

    public function test_attempts_are_limited_per_account_across_email_and_username(): void
    {
        $this->freezeSecond();
        User::factory()->create(['username' => 'ayse', 'email' => 'ayse@example.com']);

        foreach (['ayse', 'ayse@example.com', 'AYSE', 'ayse', 'ayse'] as $login) {
            $this->post('/login', ['email' => $login, 'password' => 'yanlis']);
        }

        $this->post('/login', ['email' => 'ayse@example.com', 'password' => 'password'])
            ->assertSessionHasErrors(['email' => __('auth.throttle', ['seconds' => 60])]);

        $this->assertGuest();
    }

    public function test_banned_members_can_log_in_and_see_why_they_are_banned(): void
    {
        $user = User::factory()->banned()->create();

        $this->post('/login', ['email' => $user->username, 'password' => 'password']);

        $this->assertAuthenticatedAs($user);
        $this->get('/ayarlar')->assertSee(__('ui.banned_banner'))->assertSee('Spam');
    }
}
