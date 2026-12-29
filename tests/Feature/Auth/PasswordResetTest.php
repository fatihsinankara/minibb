<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_forgotten_password_can_be_reset(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->get('/forgot-password')->assertOk();
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status', __('passwords.sent'));

        $token = '';
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token, $user) {
            $token = $notification->token;

            return $notification->toMail($user)->subject === 'Şifreni yenile';
        });

        $this->get("/reset-password/$token?email=$user->email")->assertOk()->assertSee($token);
        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'yeni-bir-sifre',
            'password_confirmation' => 'yeni-bir-sifre',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('yeni-bir-sifre', $user->fresh()->password));
    }

    public function test_an_invalid_token_is_refused(): void
    {
        $user = User::factory()->create();

        $this->post('/reset-password', [
            'token' => 'gecersiz',
            'email' => $user->email,
            'password' => 'yeni-bir-sifre',
            'password_confirmation' => 'yeni-bir-sifre',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }
}
