{{-- "1.234 yorum": a translated phrase with a formatted :count. --}}
@props(['key', 'value'])
<span class="whitespace-nowrap">{{ __($key, ['count' => Number::format($value, locale: app()->getLocale())]) }}</span>
