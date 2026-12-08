@props([
    'variant' => 'icon',
])

@if ($variant === 'menu-item')
    <button
        type="button"
        {{ $attributes->merge(['class' => 'flex min-h-11 w-full items-center justify-between gap-2.5 rounded-xl px-3 text-sm font-medium text-ak-ink transition-colors hover:bg-ak-brand-soft/70 hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand']) }}
        data-ak-theme-toggle
        aria-pressed="false"
        aria-label="Aktifkan mode gelap"
    >
        <span class="inline-flex items-center gap-2.5">
            <x-icon name="moon" class="size-4 shrink-0" data-ak-theme-icon-dark />
            <x-icon name="sun" class="hidden size-4 shrink-0" data-ak-theme-icon-light />
            <span data-ak-theme-label>Mode Gelap</span>
        </span>
    </button>
@else
    <button
        type="button"
        {{ $attributes->merge(['class' => 'inline-flex min-h-11 min-w-11 shrink-0 items-center justify-center rounded-lg text-ak-muted transition-colors hover:bg-ak-brand-soft hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand']) }}
        data-ak-theme-toggle
        aria-pressed="false"
        aria-label="Aktifkan mode gelap"
        title="Ganti mode terang/gelap"
    >
        <x-icon name="moon" class="size-5 shrink-0" data-ak-theme-icon-dark />
        <x-icon name="sun" class="hidden size-5 shrink-0" data-ak-theme-icon-light />
    </button>
@endif
