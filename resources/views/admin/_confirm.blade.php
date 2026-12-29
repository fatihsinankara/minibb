{{-- Two-step destructive action that needs no JavaScript. $action, $label, $question, $confirm; optional $method and $name (for screen readers). --}}
<details class="max-w-full">
    <summary class="inline-flex min-h-7 w-fit items-center rounded border border-danger px-2.5 py-0.5 text-xs font-semibold text-danger hover:bg-danger-soft">
        {{ $label }}@isset($name)<span class="sr-only">: {{ $name }}</span>@endisset
    </summary>
    <form method="POST" action="{{ $action }}" class="mt-2 flex flex-wrap items-center gap-2">
        @csrf
        @method($method ?? 'DELETE')
        <p class="wrap-anywhere">{{ $question }}</p>
        <x-button variant="danger" size="sm">{{ $confirm }}</x-button>
    </form>
</details>
