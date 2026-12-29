<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unverified_members_see_a_banner_and_can_ask_for_a_new_link(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create()->fresh();

        $this->actingAs($user)->get('/ayarlar')->assertSee(route('verification.send'));
        $this->get('/email/verify')->assertOk();
        $this->post(route('verification.send'))->assertSessionHas('status', 'verification-link-sent');

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_the_emailed_link_verifies_the_address(): void
    {
        $user = User::factory()->unverified()->create()->fresh();
        $mail = (new VerifyEmail)->toMail($user);

        $this->assertSame('E-posta adresini doğrula', $mail->subject);
        $this->assertStringNotContainsString("If you're having trouble", (string) $mail->render());

        $this->actingAs($user)->get($mail->actionUrl)->assertRedirect('/')->assertSessionHas('status', 'email-verified');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_a_link_for_another_address_does_not_verify(): void
    {
        $user = User::factory()->unverified()->create()->fresh();
        $url = (new VerifyEmail)->toMail($user)->actionUrl;
        $user->forceFill(['email' => 'yeni@example.com'])->save();

        $this->actingAs($user)->get($url)->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }
}
