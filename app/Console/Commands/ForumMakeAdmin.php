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

        $user->forceFill(['role' => Role::Admin])->save();
        $this->info("{$user->username} is now an admin.");

        return self::SUCCESS;
    }
}
