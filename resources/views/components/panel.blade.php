@props(['title' => null])

<section {{ $attributes->class('rounded border border-line') }}>
    @if ($title)
        <h2 class="border-b border-line bg-sunken px-4 py-2 font-semibold">{{ $title }}</h2>
    @endif
    <div class="p-4">{{ $slot }}</div>
</section>
