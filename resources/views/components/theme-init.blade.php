@php
    $forceIntro = (bool) session('ak_play_intro');
@endphp
<script>
(() => {
    try {
        const stored = window.localStorage.getItem('ak_theme');
        if (stored === 'dark' || stored === 'light') {
            document.documentElement.dataset.theme = stored;
        }
        const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const forceIntro = {{ $forceIntro ? 'true' : 'false' }};
        if (reduced) {
            document.documentElement.dataset.akIntroDone = '1';
        } else if (forceIntro) {
            window.sessionStorage.removeItem('ak_web_intro_seen');
            delete document.documentElement.dataset.akIntroDone;
        } else if (window.sessionStorage.getItem('ak_web_intro_seen') === '1') {
            document.documentElement.dataset.akIntroDone = '1';
        }
    } catch (_) {
        // Ignore storage errors in restricted browsing contexts.
    }
})();
</script>
