@php($status = session('status'))

@if (is_string($status))
    <p role="status" class="flex items-start gap-2 border-b border-line bg-success-soft px-4 py-2.5 text-success">
        <x-tabler-circle-check class="mt-0.5 size-4 shrink-0" />
        {{ Lang::has("account.status.$status") ? __("account.status.$status") : $status }}
    </p>
@endif
