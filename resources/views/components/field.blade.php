{{-- Label, hint and error around a control. The control sets id="$id" and aria-describedby="$id-help". --}}
@props(['id', 'label', 'error' => null, 'hint' => null])

<div {{ $attributes }}>
    <label for="{{ $id }}" class="mb-1 block font-semibold">{{ $label }}</label>
    {{ $slot }}
    <div id="{{ $id }}-help">
        @if ($error)
            <p class="mt-1 text-danger">{{ $error }}</p>
        @endif
        @if ($hint)
            <p class="mt-1 text-xs text-muted">{{ $hint }}</p>
        @endif
    </div>
</div>
