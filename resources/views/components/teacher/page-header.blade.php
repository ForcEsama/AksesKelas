@props([
    'eyebrow' => null,
    'title' => '',
    'subtitle' => null,
])

<header class="ak-bg-header border-b border-ak-line">
    <div class="mx-auto flex w-full max-w-6xl flex-wrap items-end justify-between gap-6 px-4 py-8 sm:px-7 sm:py-10 lg:px-10 lg:py-12">
        <div class="min-w-0 max-w-3xl">
            @if ($eyebrow)
                <p class="flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.12em] text-ak-teal-dark">
                    <span class="h-px w-7 bg-ak-teal-dark" aria-hidden="true"></span>
                    <span>{!! $eyebrow !!}</span>
                </p>
            @endif
            <h1 class="mt-3 break-words text-3xl font-semibold leading-[1.08] tracking-[-0.025em] text-ak-navy sm:text-4xl">{{ $title }}</h1>
            @if ($subtitle)
                <p class="mt-3 max-w-2xl text-sm leading-6 text-ak-muted sm:text-base sm:leading-7">{{ $subtitle }}</p>
            @endif
        </div>
        @if (isset($actions))
            <div class="flex flex-wrap items-center gap-3">
                {{ $actions }}
            </div>
        @endif
    </div>
</header>
