@php
    $isPostLoginIntro = (bool) session('ak_play_intro') && auth()->check();
    $introSubtitle = $isPostLoginIntro
        ? 'Selamat datang, ' . auth()->user()->name
        : 'Ruang Belajar Digital Inklusif';
@endphp

<div class="ak-web-intro" data-ak-web-intro aria-hidden="true">
    <div class="pointer-events-none absolute inset-6 border border-white/10 sm:inset-10" aria-hidden="true"></div>

    <button
        type="button"
        class="absolute right-5 top-5 inline-flex min-h-11 items-center rounded-lg border border-white/15 bg-white/5 px-3.5 text-xs font-semibold tracking-wide text-blue-100 transition-colors hover:bg-white/15 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white sm:right-8 sm:top-8"
        data-ak-intro-skip
        aria-label="Lewati animasi pembuka"
    >
        Lewati
    </button>

    <div class="relative z-10 flex max-w-md flex-col items-center px-6 text-center">
        <div class="ak-web-intro__emblem grid size-20 place-items-center rounded-2xl border border-white/20 bg-white/10 p-3.5 shadow-2xl shadow-blue-950/50 backdrop-blur-sm">
            <img
                class="size-full object-contain"
                src="{{ asset('images/logo/akseskelas-icon.png') }}"
                alt=""
                width="64"
                height="64"
            >
        </div>

        <div class="mt-6 overflow-hidden">
            <p class="ak-web-intro__wordmark text-3xl font-bold tracking-[-0.03em] text-white sm:text-4xl">
                Akses<span class="text-sky-300">Kelas</span>
            </p>
        </div>

        <div class="ak-web-intro__rule mt-4 h-0.5 w-16 rounded-full bg-teal-300/80"></div>

        <p class="ak-web-intro__subtitle mt-4 text-sm font-medium tracking-wide text-blue-100/90">
            {{ $introSubtitle }}
        </p>

        <div class="ak-web-intro__pillars mt-5 flex items-center gap-2.5 text-[11px] font-semibold uppercase tracking-[0.14em] text-sky-200/75">
            <span>Standar</span>
            <span class="size-1 rounded-full bg-teal-300/70"></span>
            <span>Sederhana</span>
            <span class="size-1 rounded-full bg-teal-300/70"></span>
            <span>Audio</span>
        </div>
    </div>
</div>

<script>
(() => {
    const overlay = document.querySelector('[data-ak-web-intro]');
    if (!overlay) {
        return;
    }

    const markDone = () => {
        document.documentElement.dataset.akIntroDone = '1';
        try {
            window.sessionStorage.setItem('ak_web_intro_seen', '1');
        } catch (_) {
            // Ignore storage errors in restricted browsing contexts.
        }
    };

    if (document.documentElement.dataset.akIntroDone === '1') {
        overlay.remove();
        return;
    }

    let dismissed = false;
    let removeTimer = null;

    const dismiss = () => {
        if (dismissed) {
            return;
        }
        dismissed = true;
        overlay.classList.add('is-leaving');
        removeTimer = window.setTimeout(() => {
            markDone();
            overlay.remove();
        }, 390);
    };

    const autoTimer = window.setTimeout(dismiss, 1300);
    const skipBtn = overlay.querySelector('[data-ak-intro-skip]');

    const handleKeyDown = (event) => {
        if (event.key === 'Escape') {
            window.clearTimeout(autoTimer);
            dismiss();
        }
    };

    skipBtn?.addEventListener('click', () => {
        window.clearTimeout(autoTimer);
        dismiss();
    });
    document.addEventListener('keydown', handleKeyDown);

    window.akOnCleanup?.(() => {
        window.clearTimeout(autoTimer);
        window.clearTimeout(removeTimer);
        document.removeEventListener('keydown', handleKeyDown);
        markDone();
    });
})();
</script>
