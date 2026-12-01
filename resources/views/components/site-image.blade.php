@props([
    'src' => null,
    'alt' => '',
    'fallback' => 'images/site-share.png',
    'class' => null,
    'width' => null,
    'height' => null,
    'loading' => 'lazy',
])

@php
    $fallbackUrl = setting_image_url($fallback);
    $resolvedUrl = setting_image_url(is_string($src) ? $src : null, $fallback);
@endphp

<img src="{{ $resolvedUrl }}" alt="{{ $alt }}"
    {{ $attributes->merge(array_filter([
        'class' => $class,
        'width' => $width,
        'height' => $height,
        'loading' => $loading,
    ], fn ($value) => $value !== null && $value !== '')) }}
    onerror="this.onerror=null;this.src={{ \Illuminate\Support\Js::from($fallbackUrl) }};">
