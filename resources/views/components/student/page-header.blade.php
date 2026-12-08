@props([
    'number' => null,
    'kicker' => 'Ruang belajar',
    'title',
    'description' => null,
    'maxWidth' => 'max-w-7xl',
])

<header {{ $attributes->merge(['class' => 'ak-bg-header border-b border-ak-line']) }}>
    <div class="mx-auto w-full {{ $maxWidth }} px-4 py-10 sm:px-7 sm:py-12 lg:px-10 lg:py-16">
        <div class="grid gap-6 lg:grid-cols-[minmax(0,1.35fr)_minmax(18rem,0.65fr)] lg:items-end lg:gap-12">
            <div class="min-w-0">
                <p class="flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.12em] tabular-nums text-ak-teal-dark">
                    <span class="h-px w-8 bg-ak-teal-dark" aria-hidden="true"></span>
                    <span>{{ $number ? $number.' / '.$kicker : $kicker }}</span>
                </p>
                <h1 class="mt-4 text-4xl font-semibold leading-[1.04] tracking-[-0.03em] text-ak-navy sm:text-5xl lg:text-[3.5rem]">{{ $title }}</h1>
            </div>
            <div class="min-w-0 lg:border-l lg:border-ak-line lg:pl-8">
                @if ($description)
                    <p class="max-w-xl text-base leading-7 text-ak-ink">{{ $description }}</p>
                @endif
                @if (isset($actions))
                    <div class="mt-5 flex flex-wrap items-center gap-3">
                        {{ $actions }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</header>
