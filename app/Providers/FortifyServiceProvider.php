<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Http\Responses\VerifyEmailResponse;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\VerifyEmailResponse as VerifyEmailResponseContract;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(VerifyEmailResponseContract::class, VerifyEmailResponse::class);
    }

    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        Fortify::loginView('auth.login');
        Fortify::registerView('auth.register');
        Fortify::requestPasswordResetLinkView('auth.forgot-password');
        Fortify::resetPasswordView('auth.reset-password');
        Fortify::verifyEmailView('auth.verify-email');
        Fortify::confirmPasswordView('auth.confirm-password');

        Fortify::authenticateUsing(function (Request $request): ?User {
            $user = $this->findUser($request->string('email'));

            return $user && Hash::check($request->string('password'), $user->password) ? $user : null;
        });

        // Every form Fortify handles, per form and IP address.
        RateLimiter::for('fortify', fn (Request $request) => $request->isMethodSafe()
            ? Limit::none()
            : Limit::perMinute(10)->by($request->path().'|'.$request->ip()));

        // One allowance per account, whichever of its two names is typed.
        RateLimiter::for('login', function (Request $request) {
            $login = is_string($request->input('email')) ? $request->input('email') : '';
            $account = $this->findUser($login)?->id ?? Str::lower($login);

            return Limit::perMinute(5)->by($account.'|'.$request->ip())->response(
                fn (Request $request, array $headers) => throw ValidationException::withMessages([
                    'email' => __('auth.throttle', ['seconds' => $headers['Retry-After'] ?? 60]),
                ]),
            );
        });
    }

    /** The user with this email address or username. */
    private function findUser(string $login): ?User
    {
        $login = Str::lower($login);

        return str_contains($login, '@')
            ? User::firstWhere('email', $login)
            : User::whereRaw('lower(username) = ?', [$login])->first();
    }
}
