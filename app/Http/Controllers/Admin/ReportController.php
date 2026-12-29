<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Report;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $resolved = $request->query('durum') === 'cozulen';

        $reports = Report::withContent()
            ->with('resolver:id,username')
            ->when($resolved, fn ($query) => $query->whereNotNull('resolved_at')->latest('resolved_at'))
            ->when(! $resolved, fn ($query) => $query->whereNull('resolved_at'))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.reports.index', ['reports' => $reports, 'resolved' => $resolved]);
    }

    public function resolve(Request $request, Report $report): RedirectResponse
    {
        if ($report->resolved_at === null) {
            $report->forceFill(['resolved_at' => now(), 'resolved_by' => $request->user()->id])->save();
        }

        return back()->with('status', __('admin.report_resolved'));
    }
}
