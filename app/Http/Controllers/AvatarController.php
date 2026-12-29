<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAvatarRequest;
use App\Models\User;
use App\Support\AvatarImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AvatarController extends Controller
{
    public function update(UpdateAvatarRequest $request): RedirectResponse
    {
        $path = AvatarImage::store($request->file('avatar'));

        if ($path === null) {
            return back()->withErrors(['avatar' => __('account.avatar_unreadable')], 'avatar');
        }

        $this->replace($request->user(), $path);

        return back()->with('status', 'avatar-updated');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->replace($request->user(), null);

        return back()->with('status', 'avatar-removed');
    }

    private function replace(User $user, ?string $path): void
    {
        $previous = $user->avatar_path;

        $user->forceFill(['avatar_path' => $path])->save();

        if ($previous !== null) {
            Storage::disk('public')->delete($previous);
        }
    }
}
