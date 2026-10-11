@props([
    'image' => null,
    'width' => 1280,
    'height' => 720,
    'widths' => [480, 768, 1024, 1280],
    'sizes' => '(min-width: 1280px) 1280px, 100vw',
    'options' => [],
    'eager' => false,
])
@php
    $formatted = pilotAssetFormatted($image);
    $alt = data_get($image, 'alt', '');
    $alt = is_array($alt) ? ($alt[config('pilot.default_locale', app()->getLocale())] ?? reset($alt) ?: '') : $alt;
@endphp
<img {{ $attributes->merge([
    'src' => pilotImage($image, $width, $height, $options),
    'srcset' => pilotImageSrcset($image, $width, $height, $widths, $options),
    'sizes' => $sizes,
    'alt' => $alt,
    'width' => $width,
    'height' => $height,
    'loading' => $eager ? 'eager' : 'lazy',
    'decoding' => 'async',
    'style' => $attributes->has('style') ? null : $formatted['object_position_style'],
]) }}>
