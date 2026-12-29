<?php

namespace App\Actions\Forum;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ChangeRole
{
    public function handle(User $actor, User $target, Role $role): void
    {
        DB::transaction(function () use ($actor, $target, $role) {
            // Locking the admins stops two of them from demoting each other at once and leaving none.
            $admins = User::where('role', Role::Admin)->lockForUpdate()->pluck('id');

            abort_unless($admins->contains($actor->id) && ! $actor->is($target), 403);

            $target->forceFill(['role' => $role])->save();
        }, 3);
    }
}
