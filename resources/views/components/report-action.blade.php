@props(['action', 'id'])

<details x-data="reportAction({{ Js::from(['done' => __('community.reported'), 'failed' => __('community.action_failed')]) }})" class="open:order-last open:basis-full">
    <summary class="inline-block rounded px-1.5 py-1 text-xs text-muted hover:bg-sunken hover:text-ink" x-show="! sent">{{ __('community.report') }}</summary>
    <form method="POST" action="{{ $action }}" @submit.prevent="send($el)" x-show="! sent" class="mt-1 max-w-md px-1.5">
        @csrf
        <label for="{{ $id }}" class="mb-1 block font-semibold">{{ __('community.report_reason') }}</label>
        <div class="flex gap-2">
            <input id="{{ $id }}" name="reason" required minlength="3" maxlength="500" class="h-9 min-w-0 flex-1 rounded border border-line-strong bg-surface px-2.5 text-base sm:text-sm">
            <x-button variant="secondary" ::disabled="busy">{{ __('community.report_send') }}</x-button>
        </div>
        <p role="alert" x-text="error" class="text-danger"></p>
    </form>
    <p role="status" x-text="sent ? done : ''" class="text-xs text-success"></p>
</details>
