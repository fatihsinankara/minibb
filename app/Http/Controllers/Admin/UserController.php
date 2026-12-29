<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Forum\ChangeRole;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        // Email addresses are private: moderators neither see them nor search by them.
        $showEmail = $request->user()->isAdmin();
        $q = $request->string('q')->trim()->toString();
        $role = Role::tryFrom($request->string('role')->toString());
        $banned = $request->boolean('banned');
        $like = '%'.addcslashes($q, '%_\\').'%';

        $users = User::select(['id', 'username', 'role', 'avatar_path', 'banned_at', 'created_at', ...($showEmail ? ['email'] : [])])
            ->when($q !== '', fn ($query) => $query->where(fn ($query) => $query
                ->whereRaw('username like ? escape ?', [$like, '\\'])
                ->when($showEmail, fn ($query) => $query->orWhereRaw('email like ? escape ?', [$like, '\\']))))
            ->when($role, fn ($query) => $query->where('role', $role))
            ->when($banned, fn ($query) => $query->whereNotNull('banned_at'))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'q' => $q,
            'role' => $role,
            'banned' => $banned,
            'roles' => Role::cases(),
            'showEmail' => $showEmail,
        ]);
    }

    public function edit(Request $request, User $user): View
    {
        $showEmail = $request->user()->isAdmin();

        if (! $showEmail) {
            $user->offsetUnset('email');
        }

        return view('admin.users.edit', ['user' => $user, 'roles' => Role::cases(), 'showEmail' => $showEmail]);
    }

    public function ban(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('ban', $user);

        $data = $request->validate(
            ['reason' => ['required', 'string', 'max:255']],
            attributes: ['reason' => __('admin.reason')],
        );

        $user->forceFill(['banned_at' => $user->banned_at ?? now(), 'ban_reason' => $data['reason']])->save();

        return back()->with('status', __('admin.user_banned'));
    }

    public function unban(User $user): RedirectResponse
    {
        Gate::authorize('ban', $user);

        $user->forceFill(['banned_at' => null, 'ban_reason' => null])->save();

        return back()->with('status', __('admin.user_unbanned'));
    }

    public function role(Request $request, User $user, ChangeRole $change): RedirectResponse
    {
        Gate::authorize('changeRole', $user);

        $role = Role::from($request->validate(
            ['role' => ['required', Rule::enum(Role::class)]],
            attributes: ['role' => __('admin.role')],
        )['role']);

        // Admins cannot be banned, so a banned member must not be promoted.
        if ($role !== Role::Member && $user->isBanned()) {
            throw ValidationException::withMessages(['role' => __('admin.banned_cannot_be_staff')]);
        }

        $change->handle($request->user(), $user, $role);

        return back()->with('status', __('admin.role_changed'));
    }

    public function removeAvatar(User $user): RedirectResponse
    {
        Gate::authorize('removeAvatar', $user);

        $path = $user->avatar_path;

        if ($path !== null) {
            $user->forceFill(['avatar_path' => null])->save();
            Storage::disk('public')->delete($path);
        }

        return back()->with('status', __('admin.avatar_removed'));
    }
}
