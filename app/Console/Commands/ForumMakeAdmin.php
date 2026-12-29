<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('forum:make-admin {username}')]
#[Description('Give a user the admin role')]
class ForumMakeAdmin extends Command
{
    public function handle(): int
    {
        $user = User::where('username', $this->argument('username'))->first();

        if (! $user) {
            $this->error('No user with that username.');

            return self::FAILURE;
        }

        // Admins cannot be banned, so this would make the ban permanent protection.
        if ($user->isBanned()) {
            $this->error("{$user->username} is banned. Lift the ban before making this account an admin.");

            return self::FAILURE;
        }

        $user->forceFill(['role' => Role::Admin])->save();
        $this->info("{$user->username} is now an admin.");

        return self::SUCCESS;
    }
}
