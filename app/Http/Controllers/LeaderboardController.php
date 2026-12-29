<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;

class LeaderboardController extends Controller
{
    public function __invoke(): View
    {
        $users = User::where('thanks_received_count', '>', 0)
            ->whereNull('banned_at')
            ->orderByDesc('thanks_received_count')
            ->orderBy('id')
            ->limit(50)
            ->get();

        // Equal thanks share a rank.
        $rank = 0;
        $previous = null;

        foreach ($users as $position => $user) {
            if ($user->thanks_received_count !== $previous) {
                $rank = $position + 1;
                $previous = $user->thanks_received_count;
            }

            $user->setAttribute('rank', $rank);
        }

        return view('leaderboard.index', ['users' => $users]);
    }
}
