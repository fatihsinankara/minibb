{{-- Sends the post to the reply editor. Quotes inside it are left out. --}}
@props(['post'])

@php
    $own = trim(preg_replace('/^>.*\R?/m', '', $post->body));
    $quote = ['author' => $post->user->username, 'text' => $own !== '' ? $own : $post->body];
@endphp

<x-post-action type="button" x-data="{ quote: {{ Js::from($quote) }} }" x-cloak @click="$dispatch('editor:quote', quote)">{{ __('forum.quote') }}</x-post-action>
