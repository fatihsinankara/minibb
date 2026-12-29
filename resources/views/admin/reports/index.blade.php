<x-layout :title="__('admin.reports')" :sidebar="false" :breadcrumbs="[[__('ui.nav.admin'), route('admin.dashboard')], [__('admin.reports'), null]]">
    @include('admin._nav')
    <x-page-header :title="__('admin.reports')">
        <nav aria-label="{{ __('admin.report_status') }}" class="flex gap-1">
            @foreach ([[false, __('admin.open'), route('admin.reports.index')], [true, __('admin.resolved'), route('admin.reports.index', ['durum' => 'cozulen'])]] as [$value, $label, $url])
                <a href="{{ $url }}" @if ($resolved === $value) aria-current="page" @endif
                    class="rounded px-2.5 py-1 text-muted hover:text-ink aria-[current]:bg-accent-soft aria-[current]:font-semibold aria-[current]:text-accent">{{ $label }}</a>
            @endforeach
        </nav>
    </x-page-header>

    @if ($reports->isEmpty())
        <x-empty-state icon="flag" :title="__($resolved ? 'admin.no_resolved_reports' : 'admin.no_open_reports')" />
    @else
        <ul>
            @foreach ($reports as $report)
                @include('admin.reports._report')
            @endforeach
        </ul>
        <div class="px-4 py-3">{{ $reports->links() }}</div>
    @endif
</x-layout>
