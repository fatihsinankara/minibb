{{-- A destructive action in two steps that needs no JavaScript. --}}
@props(['action', 'label', 'question', 'confirm' => __('forum.confirm_delete_yes'), 'method' => 'DELETE'])

<details {{ $attributes->class('open:order-last open:basis-full') }}>
    <summary class="inline-block rounded px-1.5 py-1 text-xs text-muted hover:bg-sunken hover:text-danger">{{ $label }}</summary>
    <form method="POST" action="{{ $action }}" class="mt-1 flex flex-wrap items-center gap-2 px-1.5">
        @csrf
        @method($method)
        <span>{{ $question }}</span>
        <x-button variant="danger" size="sm">{{ $confirm }}</x-button>
    </form>
</details>
