<nav class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-5 border-t border-ak-line bg-ak-surface/95 px-1 pb-[max(0.5rem,env(safe-area-inset-bottom))] pt-2 backdrop-blur-sm lg:hidden" aria-label="Navigasi siswa">
    <a class="flex min-h-12 flex-col items-center justify-center gap-1 rounded-lg px-1 text-xs font-medium text-ak-muted transition-colors hover:bg-ak-brand-soft hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand {{ $activePage === 'dashboard' ? 'bg-ak-brand-soft text-ak-brand font-semibold' : '' }}" href="{{ route('student.dashboard') }}" @if ($activePage === 'dashboard') aria-current="page" @endif>
        <x-icon name="house" class="size-5" /><span>Beranda</span>
    </a>
    <a class="flex min-h-12 flex-col items-center justify-center gap-1 rounded-lg px-1 text-xs font-medium text-ak-muted transition-colors hover:bg-ak-brand-soft hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand {{ $activePage === 'my-class' ? 'bg-ak-brand-soft text-ak-brand font-semibold' : '' }}" href="{{ route('student.my-class') }}" @if ($activePage === 'my-class') aria-current="page" @endif>
        <x-icon name="school" class="size-5" /><span>Kelas</span>
    </a>
    <a class="flex min-h-12 flex-col items-center justify-center gap-1 rounded-lg px-1 text-xs font-medium text-ak-muted transition-colors hover:bg-ak-brand-soft hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand {{ $activePage === 'materials' ? 'bg-ak-brand-soft text-ak-brand font-semibold' : '' }}" href="{{ route('student.materials') }}" @if ($activePage === 'materials') aria-current="page" @endif>
        <x-icon name="library" class="size-5" /><span>Materi</span>
    </a>
    <a class="flex min-h-12 flex-col items-center justify-center gap-1 rounded-lg px-1 text-xs font-medium text-ak-muted transition-colors hover:bg-ak-brand-soft hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand {{ $activePage === 'evaluations' ? 'bg-ak-brand-soft text-ak-brand font-semibold' : '' }}" href="{{ route('student.evaluations') }}" @if ($activePage === 'evaluations') aria-current="page" @endif>
        <x-icon name="clipboard-list" class="size-5" /><span>Evaluasi</span>
    </a>
    <a class="flex min-h-12 flex-col items-center justify-center gap-1 rounded-lg px-1 text-xs font-medium text-ak-muted transition-colors hover:bg-ak-brand-soft hover:text-ak-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ak-brand {{ $activePage === 'progress' ? 'bg-ak-brand-soft text-ak-brand font-semibold' : '' }}" href="{{ route('student.progress') }}" @if ($activePage === 'progress') aria-current="page" @endif>
        <x-icon name="chart-no-axes-combined" class="size-5" /><span>Progres</span>
    </a>
</nav>
