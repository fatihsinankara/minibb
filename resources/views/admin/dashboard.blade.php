<x-layout :title="__('ui.nav.admin')" :sidebar="false" :breadcrumbs="[[__('ui.nav.admin'), null]]">
    @include('admin._nav')
    <x-page-header :title="__('ui.nav.admin')" />

    <dl class="flex flex-wrap gap-x-5 gap-y-1 border-b border-line px-4 py-2">
        @foreach ([
            [__('admin.open_reports'), $openReportsCount],
            [__('admin.users'), $totals['users']],
            [__('admin.discussions'), $totals['discussions']],
            [__('admin.comments'), $totals['comments']],
        ] as [$label, $count])
            <div class="flex gap-1.5">
                <dt class="text-muted">{{ $label }}</dt>
                <dd class="font-semibold">{{ $count }}</dd>
            </div>
        @endforeach
    </dl>

    <div class="lg:grid lg:grid-cols-[minmax(0,1fr)_258px]">
        <section class="min-w-0">
            <h2 class="border-b border-line bg-sunken px-4 py-2 font-semibold">{{ __('admin.latest_reports') }}</h2>
            @if ($latestReports->isEmpty())
                <p class="border-b border-line px-4 py-3 text-muted">{{ __('admin.no_open_reports') }}</p>
            @else
                <ul>
                    @foreach ($latestReports as $report)
                        @include('admin.reports._report')
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="min-w-0 lg:border-l lg:border-line">
            <h2 class="border-b border-line bg-sunken px-4 py-2 font-semibold">{{ __('admin.new_members') }}</h2>
            <ul>
                @foreach ($newMembers as $member)
                    <li class="flex items-center gap-2 border-b border-line px-4 py-2">
                        <x-avatar :user="$member" size="sm" />
                        <a href="{{ route('admin.users.edit', $member) }}" class="min-w-0 truncate text-accent hover:underline">{{ $member->username }}</a>
                        <x-time :at="$member->created_at" class="ml-auto text-xs text-muted" />
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</x-layout>
