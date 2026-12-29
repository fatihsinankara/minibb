{{-- Shared admin navigation: only what the current role may open. --}}
<nav aria-label="{{ __('admin.navigation') }}" class="flex flex-wrap gap-x-1 border-b border-line px-2">
    @foreach ([
        ['admin.dashboard', 'admin.dashboard', __('admin.summary'), true],
        ['admin.users.index', 'admin.users.*', __('admin.users'), true],
        ['admin.reports.index', 'admin.reports.*', __('admin.reports'), true],
        ['admin.categories.index', 'admin.categories.*', __('admin.categories'), Gate::allows('manage', \App\Models\Category::class)],
        ['admin.ads.index', 'admin.ads.*', __('admin.ads'), Gate::allows('manage', \App\Models\Ad::class)],
    ] as [$name, $pattern, $label, $allowed])
        @if ($allowed)
            <a href="{{ route($name) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif
                class="border-b-2 border-transparent px-2 py-2 text-muted hover:text-ink aria-[current]:border-accent aria-[current]:font-semibold aria-[current]:text-accent">{{ $label }}</a>
        @endif
    @endforeach
</nav>
