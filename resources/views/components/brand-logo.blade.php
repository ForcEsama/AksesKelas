@props([
    'variant' => 'mark',
    'size' => 'md',
])

@php
    $iconClass = match ($size) {
        'lg' => 'h-9 w-auto',
        default => 'h-8 w-auto',
    };
    $textClass = match ($size) {
        'lg' => 'text-xl',
        default => 'text-lg',
    };
    $src = $variant === 'icon'
        ? asset('images/logo/akseskelas-icon.png')
        : asset('images/logo/akseskelas-mark.png');
    $dimensions = $variant === 'icon'
        ? ['width' => 276, 'height' => 307]
        : ['width' => 308, 'height' => 307];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <img
        class="{{ $iconClass }} shrink-0 object-contain"
        src="{{ $src }}"
        alt=""
        width="{{ $dimensions['width'] }}"
        height="{{ $dimensions['height'] }}"
        aria-hidden="true"
    >
    <span class="{{ $textClass }} font-bold tracking-tight text-ak-navy">Akses<span class="text-ak-brand">Kelas</span></span>
</span>
