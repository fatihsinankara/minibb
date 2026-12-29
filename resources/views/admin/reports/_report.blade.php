@php
    $content = $report->reportable;
    $isComment = $content instanceof \App\Models\Comment;
    $title = $isComment ? $content->discussion?->title : $content?->title;
@endphp

<li class="space-y-1 border-b border-line px-4 py-3">
    <p class="flex flex-wrap items-center gap-x-2 gap-y-1">
        <x-tag>{{ __($isComment ? 'admin.comment' : 'admin.discussion') }}</x-tag>
        @if ($content?->trashed())
            <x-tag tone="danger">{{ __('admin.trashed') }}</x-tag>
        @endif
        @if ($report->url())
            <a href="{{ $report->url() }}" class="min-w-0 font-semibold text-accent wrap-anywhere hover:underline">{{ $title ?? __('admin.content_gone') }}</a>
        @else
            <span class="text-muted">{{ __('admin.content_gone') }}</span>
        @endif
    </p>
    @if ($content)
        <p class="text-muted wrap-anywhere">{{ $content->user?->username }}: {{ Str::limit(Str::squish(html_entity_decode(strip_tags($content->body_html), ENT_QUOTES | ENT_HTML5)), 160) }}</p>
    @endif
    <p class="wrap-anywhere"><span class="font-semibold">{{ __('admin.report_reason') }}:</span> {{ $report->reason }}</p>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="text-xs text-muted">
            {{ __('admin.reported_by', ['name' => $report->user?->username]) }} · <x-time :at="$report->created_at" />
            @if ($report->resolved_at)
                · {{ __('admin.resolved_by', ['name' => $report->resolver?->username ?? '—']) }} · <x-time :at="$report->resolved_at" />
            @endif
        </p>
        @unless ($report->resolved_at)
            <form method="POST" action="{{ route('admin.reports.resolve', $report) }}">
                @csrf
                <x-button variant="secondary" size="sm">{{ __('admin.resolve') }}</x-button>
            </form>
        @endunless
    </div>
</li>
