{{-- Plain text of a post: the search excerpt when there is one, otherwise its beginning. --}}
@props(['of'])

@php
    $text = $of->hasAttribute('excerpt')
        ? $of->excerpt
        : Str::limit(Str::squish(html_entity_decode(strip_tags($of->body_html), ENT_QUOTES | ENT_HTML5)), 180);
@endphp

<p {{ $attributes->class('mt-0.5 wrap-anywhere') }}>{{ $text }}</p>
