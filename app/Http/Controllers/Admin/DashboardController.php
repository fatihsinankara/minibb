<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Discussion;
use App\Models\Report;
use App\Models\User;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'openReportsCount' => Report::whereNull('resolved_at')->count(),
            'totals' => [
                'users' => User::count(),
                'discussions' => Discussion::count(),
                'comments' => Comment::count(),
            ],
            'newMembers' => User::select(['id', 'username', 'role', 'avatar_path', 'banned_at', 'created_at'])
                ->latest('id')->limit(5)->get(),
            'latestReports' => Report::whereNull('resolved_at')->withContent()->latest('id')->limit(5)->get(),
        ]);
    }
}
