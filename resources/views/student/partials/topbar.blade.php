@php
    $studentName = $studentName ?? auth()->user()?->name ?? 'Siswa';
    $studentInitials = collect(explode(' ', trim($studentName)))
        ->filter()
        ->map(fn ($part) => mb_substr($part, 0, 1))
        ->take(2)
        ->implode('');
    $navItems = [
        ['key' => 'dashboard', 'label' => 'Beranda', 'icon' => 'house', 'route' => 'student.dashboard'],
        ['key' => 'my-class', 'label' => 'Kelas Saya', 'icon' => 'school', 'route' => 'student.my-class'],
        ['key' => 'materials', 'label' => 'Materi Pembelajaran', 'icon' => 'library', 'route' => 'student.materials'],
        ['key' => 'evaluations', 'label' => 'Tugas & Evaluasi', 'icon' => 'clipboard-list', 'route' => 'student.evaluations'],
    ];
@endphp

<header class="border-b border-ak-line bg-ak-surface">
    <div class="mx-auto flex min-h-16 w-full max-w-7xl items-center gap-3 px-4 sm:px-7 lg:px-10">
        <a class="flex min-h-11 items-center gap-2.5 rounded-lg text-ak-navy no-underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" href="{{ route('student.dashboard') }}" aria-label="AksesKelas, beranda siswa">
            <span class="grid size-9 place-items-center rounded-xl bg-ak-brand text-white" aria-hidden="true">
                <x-icon name="book-open" class="size-5" />
            </span>
            <span class="font-semibold tracking-tight">AksesKelas</span>
        </a>

        <nav class="ml-4 hidden items-center gap-1 lg:flex" aria-label="Menu siswa">
            @foreach ($navItems as $item)
                <a class="flex min-h-11 items-center gap-2 rounded-lg px-3 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand {{ ($activePage ?? null) === $item['key'] ? 'bg-ak-brand-soft text-ak-brand' : 'text-ak-ink hover:bg-ak-brand-soft hover:text-ak-brand' }}" href="{{ route($item['route']) }}" @if (($activePage ?? null) === $item['key']) aria-current="page" @endif>
                    <x-icon :name="$item['icon']" class="size-4 shrink-0" /><span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>

        <div class="ml-auto flex min-w-0 items-center gap-2 sm:gap-3">
            <a class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-lg px-2 text-sm font-medium text-ak-muted transition-colors hover:bg-ak-brand-soft hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand sm:px-3 {{ ($activePage ?? null) === 'accessibility-settings' ? 'bg-ak-brand-soft text-ak-brand' : '' }}" href="{{ route('student.accessibility-settings') }}" aria-label="Pengaturan Aksesibilitas" title="Pengaturan Aksesibilitas" @if (($activePage ?? null) === 'accessibility-settings') aria-current="page" @endif>
                <x-icon name="accessibility" class="size-5 shrink-0" /><span class="hidden sm:inline">Aksesibilitas</span>
            </a>
            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-ak-brand-soft text-sm font-semibold text-ak-brand" aria-hidden="true">{{ $studentInitials }}</span>
            <span class="hidden max-w-48 truncate text-sm font-medium text-ak-navy sm:block">{{ $studentName }}</span>
            <form class="hidden border-l border-ak-line pl-3 lg:block" method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="flex min-h-11 items-center gap-2 rounded-lg px-2 text-sm font-medium text-ak-muted transition-colors hover:bg-ak-brand-soft hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand" type="submit">
                    <x-icon name="log-out" class="size-4 shrink-0" /><span>Keluar</span>
                </button>
            </form>
        </div>
    </div>
</header>
