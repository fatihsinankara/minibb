<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, string> */
    private function form(array $changes = []): array
    {
        return [
            'username' => 'Ayse_42',
            'email' => 'Ayse@Example.com',
            'password' => 'uzun-bir-sifre',
            'password_confirmation' => 'uzun-bir-sifre',
            ...$changes,
        ];
    }

    public function test_a_guest_can_register_and_is_asked_to_verify_the_address(): void
    {
        Notification::fake();

        $this->get('/register')->assertOk();
        $this->post('/register', $this->form(['role' => 'admin']))->assertRedirect('/');

        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('Ayse_42', $user->username);
        $this->assertSame('ayse@example.com', $user->email);
        $this->assertSame(Role::Member, $user->role);
        $this->assertFalse($user->hasVerifiedEmail());
        $this->assertNotNull($user->all_read_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    #[DataProvider('invalidUsernames')]
    public function test_unsuitable_usernames_are_refused(mixed $username): void
    {
        $this->post('/register', $this->form(['username' => $username]))->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    /** @return array<string, array{mixed}> */
    public static function invalidUsernames(): array
    {
        return [
            'too short' => ['ab'],
            'too long' => [str_repeat('a', 21)],
            'space' => ['ayse can'],
            'non-ASCII letter' => ['ayşe'],
            'trailing newline' => ["ayse\n@"],
            'reserved' => ['Moderator'],
            'not text' => [['ayse']],
        ];
    }

    public function test_username_and_email_are_unique_whatever_their_case(): void
    {
        User::factory()->create(['username' => 'ayse_42', 'email' => 'ayse@example.com']);

        $this->post('/register', $this->form())->assertSessionHasErrors(['username', 'email']);
    }
}
