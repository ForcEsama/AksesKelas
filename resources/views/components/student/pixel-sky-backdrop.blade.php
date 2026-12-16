<div class="ak-pixel-sky-backdrop" data-ak-pixel-sky aria-hidden="true">
    {{-- Light Mode: Stepped Pixel-Art Morning Sky --}}
    <svg
        class="ak-pixel-sky-svg ak-pixel-sky-day"
        viewBox="0 0 320 120"
        preserveAspectRatio="xMidYMid slice"
        shape-rendering="crispEdges"
        focusable="false"
    >
        {{-- Stepped 5-band sky --}}
        <rect x="0" y="0" width="320" height="24" fill="#c3e1ff" />
        <rect x="0" y="24" width="320" height="24" fill="#d3e9ff" />
        <rect x="0" y="48" width="320" height="24" fill="#e2f1ff" />
        <rect x="0" y="72" width="320" height="24" fill="#edf6ff" />
        <rect x="0" y="96" width="320" height="24" fill="#f6fbff" />

        {{-- Subtle pixel dither seams between sky bands --}}
        <g fill="#d3e9ff">
            <rect x="4" y="22" width="4" height="2" /><rect x="16" y="22" width="4" height="2" /><rect x="28" y="22" width="4" height="2" /><rect x="44" y="22" width="4" height="2" /><rect x="60" y="22" width="4" height="2" /><rect x="76" y="22" width="4" height="2" /><rect x="92" y="22" width="4" height="2" /><rect x="108" y="22" width="4" height="2" /><rect x="124" y="22" width="4" height="2" /><rect x="140" y="22" width="4" height="2" /><rect x="156" y="22" width="4" height="2" /><rect x="172" y="22" width="4" height="2" /><rect x="188" y="22" width="4" height="2" /><rect x="204" y="22" width="4" height="2" /><rect x="220" y="22" width="4" height="2" /><rect x="236" y="22" width="4" height="2" /><rect x="252" y="22" width="4" height="2" /><rect x="268" y="22" width="4" height="2" /><rect x="284" y="22" width="4" height="2" /><rect x="300" y="22" width="4" height="2" /><rect x="312" y="22" width="4" height="2" />
        </g>
        <g fill="#e2f1ff">
            <rect x="8" y="46" width="4" height="2" /><rect x="24" y="46" width="4" height="2" /><rect x="40" y="46" width="4" height="2" /><rect x="56" y="46" width="4" height="2" /><rect x="72" y="46" width="4" height="2" /><rect x="88" y="46" width="4" height="2" /><rect x="104" y="46" width="4" height="2" /><rect x="120" y="46" width="4" height="2" /><rect x="136" y="46" width="4" height="2" /><rect x="152" y="46" width="4" height="2" /><rect x="168" y="46" width="4" height="2" /><rect x="184" y="46" width="4" height="2" /><rect x="200" y="46" width="4" height="2" /><rect x="216" y="46" width="4" height="2" /><rect x="232" y="46" width="4" height="2" /><rect x="248" y="46" width="4" height="2" /><rect x="264" y="46" width="4" height="2" /><rect x="280" y="46" width="4" height="2" /><rect x="296" y="46" width="4" height="2" /><rect x="312" y="46" width="4" height="2" />
        </g>

        {{-- Pixel Sun (animates down on sunset / rises on sunrise) --}}
        <g class="ak-pixel-sun">
            <rect x="272" y="8" width="16" height="16" fill="#fef3c7" opacity="0.65" />
            <rect x="274" y="6" width="12" height="20" fill="#fef3c7" opacity="0.65" />
            <rect x="270" y="10" width="20" height="12" fill="#fef3c7" opacity="0.65" />
            <rect x="276" y="10" width="8" height="12" fill="#fde68a" />
            <rect x="274" y="12" width="12" height="8" fill="#fde68a" />
            <rect x="276" y="12" width="8" height="8" fill="#fffbeb" />
        </g>

        {{-- Distant slow-drifting pixel clouds --}}
        <g class="ak-pixel-cloud-slow">
            <rect x="26" y="16" width="12" height="4" fill="#ffffff" opacity="0.85" />
            <rect x="20" y="20" width="26" height="4" fill="#ffffff" opacity="0.85" />
            <rect x="16" y="24" width="34" height="4" fill="#ffffff" opacity="0.85" />
            <rect x="18" y="28" width="30" height="2" fill="#cbe2fa" opacity="0.85" />

            <rect x="148" y="12" width="16" height="4" fill="#ffffff" opacity="0.8" />
            <rect x="140" y="16" width="34" height="4" fill="#ffffff" opacity="0.8" />
            <rect x="134" y="20" width="46" height="4" fill="#ffffff" opacity="0.8" />
            <rect x="138" y="24" width="38" height="2" fill="#cbe2fa" opacity="0.8" />

            <rect x="242" y="34" width="14" height="4" fill="#ffffff" opacity="0.82" />
            <rect x="234" y="38" width="30" height="4" fill="#ffffff" opacity="0.82" />
            <rect x="230" y="42" width="38" height="4" fill="#ffffff" opacity="0.82" />
            <rect x="234" y="46" width="30" height="2" fill="#cbe2fa" opacity="0.82" />
        </g>

        {{-- Foreground gentle-drifting pixel clouds --}}
        <g class="ak-pixel-cloud-fast">
            <rect x="64" y="54" width="14" height="4" fill="#ffffff" opacity="0.72" />
            <rect x="56" y="58" width="30" height="4" fill="#ffffff" opacity="0.72" />
            <rect x="52" y="62" width="38" height="4" fill="#ffffff" opacity="0.72" />
            <rect x="56" y="66" width="30" height="2" fill="#d3e6fb" opacity="0.72" />

            <rect x="196" y="56" width="12" height="4" fill="#ffffff" opacity="0.65" />
            <rect x="190" y="60" width="26" height="4" fill="#ffffff" opacity="0.65" />
            <rect x="192" y="64" width="22" height="2" fill="#d3e6fb" opacity="0.65" />
        </g>

        {{-- Crisp pixel-art cloud horizon deck along bottom edge --}}
        <g fill="#ffffff" opacity="0.75">
            <rect x="0" y="108" width="36" height="12" />
            <rect x="8" y="104" width="22" height="4" />
            <rect x="36" y="112" width="44" height="8" />
            <rect x="46" y="108" width="24" height="4" />
            <rect x="80" y="106" width="52" height="14" />
            <rect x="92" y="102" width="28" height="4" />
            <rect x="132" y="110" width="48" height="10" />
            <rect x="144" y="106" width="24" height="4" />
            <rect x="180" y="104" width="58" height="16" />
            <rect x="194" y="100" width="30" height="4" />
            <rect x="238" y="110" width="42" height="10" />
            <rect x="280" y="104" width="40" height="16" />
            <rect x="290" y="100" width="22" height="4" />
        </g>
        <g fill="#d6e9fc" opacity="0.7">
            <rect x="0" y="116" width="320" height="4" />
        </g>
    </svg>

    {{-- Dark Mode: Stepped Pixel-Art Starry Night Sky --}}
    <svg
        class="ak-pixel-sky-svg ak-pixel-sky-night"
        viewBox="0 0 320 120"
        preserveAspectRatio="xMidYMid slice"
        shape-rendering="crispEdges"
        focusable="false"
    >
        {{-- Stepped 5-band midnight sky --}}
        <rect x="0" y="0" width="320" height="24" fill="#060c1a" />
        <rect x="0" y="24" width="320" height="24" fill="#091326" />
        <rect x="0" y="48" width="320" height="24" fill="#0d1b34" />
        <rect x="0" y="72" width="320" height="24" fill="#102242" />
        <rect x="0" y="96" width="320" height="24" fill="#13294d" />

        {{-- Subtle pixel dither seams --}}
        <g fill="#091326">
            <rect x="6" y="22" width="4" height="2" /><rect x="22" y="22" width="4" height="2" /><rect x="38" y="22" width="4" height="2" /><rect x="54" y="22" width="4" height="2" /><rect x="70" y="22" width="4" height="2" /><rect x="86" y="22" width="4" height="2" /><rect x="102" y="22" width="4" height="2" /><rect x="118" y="22" width="4" height="2" /><rect x="134" y="22" width="4" height="2" /><rect x="150" y="22" width="4" height="2" /><rect x="166" y="22" width="4" height="2" /><rect x="182" y="22" width="4" height="2" /><rect x="198" y="22" width="4" height="2" /><rect x="214" y="22" width="4" height="2" /><rect x="230" y="22" width="4" height="2" /><rect x="246" y="22" width="4" height="2" /><rect x="262" y="22" width="4" height="2" /><rect x="278" y="22" width="4" height="2" /><rect x="294" y="22" width="4" height="2" /><rect x="310" y="22" width="4" height="2" />
        </g>
        <g fill="#0d1b34">
            <rect x="10" y="46" width="4" height="2" /><rect x="26" y="46" width="4" height="2" /><rect x="42" y="46" width="4" height="2" /><rect x="58" y="46" width="4" height="2" /><rect x="74" y="46" width="4" height="2" /><rect x="90" y="46" width="4" height="2" /><rect x="106" y="46" width="4" height="2" /><rect x="122" y="46" width="4" height="2" /><rect x="138" y="46" width="4" height="2" /><rect x="154" y="46" width="4" height="2" /><rect x="170" y="46" width="4" height="2" /><rect x="186" y="46" width="4" height="2" /><rect x="202" y="46" width="4" height="2" /><rect x="218" y="46" width="4" height="2" /><rect x="234" y="46" width="4" height="2" /><rect x="250" y="46" width="4" height="2" /><rect x="266" y="46" width="4" height="2" /><rect x="282" y="46" width="4" height="2" /><rect x="298" y="46" width="4" height="2" /><rect x="314" y="46" width="4" height="2" />
        </g>

        {{-- Pixel Crescent Moon (rises on sunset / sets on sunrise) --}}
        <g class="ak-pixel-moon">
            <rect x="274" y="8" width="12" height="16" fill="#60a5fa" opacity="0.12" />
            <rect x="272" y="10" width="16" height="12" fill="#60a5fa" opacity="0.12" />
            <rect x="276" y="10" width="6" height="2" fill="#fef3c7" />
            <rect x="274" y="12" width="4" height="2" fill="#fef3c7" />
            <rect x="274" y="14" width="2" height="4" fill="#fde68a" />
            <rect x="274" y="18" width="4" height="2" fill="#fef3c7" />
            <rect x="276" y="20" width="6" height="2" fill="#fef3c7" />
            <rect x="282" y="18" width="2" height="2" fill="#fde68a" />
        </g>

        {{-- Crisp 1x1 pixel starfield --}}
        <g fill="#93c5fd" opacity="0.55">
            <rect x="14" y="10" width="2" height="2" />
            <rect x="46" y="18" width="2" height="2" />
            <rect x="78" y="8" width="2" height="2" />
            <rect x="112" y="24" width="2" height="2" />
            <rect x="146" y="14" width="2" height="2" />
            <rect x="184" y="28" width="2" height="2" />
            <rect x="218" y="10" width="2" height="2" />
            <rect x="248" y="22" width="2" height="2" />
            <rect x="302" y="14" width="2" height="2" />
            <rect x="32" y="42" width="2" height="2" />
            <rect x="96" y="48" width="2" height="2" />
            <rect x="164" y="40" width="2" height="2" />
            <rect x="232" y="44" width="2" height="2" />
            <rect x="294" y="38" width="2" height="2" />
        </g>

        {{-- Twinkling pixel cross-stars --}}
        <g class="ak-pixel-star-a" fill="#e0f2fe">
            <rect x="28" y="14" width="2" height="6" />
            <rect x="26" y="16" width="6" height="2" />
            <rect x="132" y="18" width="2" height="6" />
            <rect x="130" y="20" width="6" height="2" />
            <rect x="244" y="10" width="2" height="6" />
            <rect x="242" y="12" width="6" height="2" />
        </g>
        <g class="ak-pixel-star-b" fill="#5eead4">
            <rect x="88" y="28" width="2" height="6" />
            <rect x="86" y="30" width="6" height="2" />
            <rect x="202" y="22" width="2" height="6" />
            <rect x="200" y="24" width="6" height="2" />
            <rect x="304" y="26" width="2" height="6" />
            <rect x="302" y="28" width="6" height="2" />
        </g>

        {{-- Nocturnal drifting pixel clouds --}}
        <g class="ak-pixel-cloud-slow">
            <rect x="22" y="64" width="14" height="4" fill="#17315c" opacity="0.72" />
            <rect x="14" y="68" width="32" height="4" fill="#17315c" opacity="0.72" />
            <rect x="10" y="72" width="40" height="4" fill="#12284c" opacity="0.72" />

            <rect x="156" y="54" width="16" height="4" fill="#17315c" opacity="0.65" />
            <rect x="148" y="58" width="34" height="4" fill="#17315c" opacity="0.65" />
            <rect x="144" y="62" width="42" height="4" fill="#12284c" opacity="0.65" />

            <rect x="252" y="62" width="14" height="4" fill="#17315c" opacity="0.7" />
            <rect x="244" y="66" width="30" height="4" fill="#17315c" opacity="0.7" />
            <rect x="240" y="70" width="38" height="4" fill="#12284c" opacity="0.7" />
        </g>

        {{-- Bottom nocturnal pixel cloud horizon --}}
        <g fill="#162e57" opacity="0.8">
            <rect x="0" y="108" width="38" height="12" />
            <rect x="10" y="104" width="22" height="4" />
            <rect x="38" y="112" width="44" height="8" />
            <rect x="82" y="106" width="54" height="14" />
            <rect x="94" y="102" width="28" height="4" />
            <rect x="136" y="110" width="46" height="10" />
            <rect x="182" y="104" width="58" height="16" />
            <rect x="196" y="100" width="30" height="4" />
            <rect x="240" y="110" width="40" height="10" />
            <rect x="280" y="104" width="40" height="16" />
            <rect x="292" y="100" width="20" height="4" />
        </g>
        <g fill="#1d3d6e" opacity="0.65">
            <rect x="10" y="104" width="22" height="2" />
            <rect x="94" y="102" width="28" height="2" />
            <rect x="196" y="100" width="30" height="2" />
            <rect x="292" y="100" width="20" height="2" />
        </g>
    </svg>

    {{-- Stepped Pixel Twilight Band (briefly illuminates horizon during sunset/sunrise) --}}
    <svg
        class="ak-pixel-sky-svg ak-pixel-sky-twilight"
        viewBox="0 0 320 120"
        preserveAspectRatio="xMidYMid slice"
        shape-rendering="crispEdges"
        focusable="false"
    >
        <rect x="0" y="54" width="320" height="18" fill="#fb923c" opacity="0.16" />
        <rect x="0" y="72" width="320" height="20" fill="#f97316" opacity="0.24" />
        <rect x="0" y="92" width="320" height="28" fill="#fdba74" opacity="0.34" />
        <g fill="#fde047" opacity="0.32">
            <rect x="236" y="96" width="76" height="8" />
            <rect x="252" y="88" width="46" height="8" />
            <rect x="264" y="82" width="24" height="6" />
        </g>
    </svg>

    {{-- Soft directional readability scrim keeping hero typography WCAG AA+ --}}
    <div class="ak-pixel-sky-scrim"></div>
</div>

<script>
(() => {
    const backdrop = document.querySelector('[data-ak-pixel-sky]');
    if (!backdrop || window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches) return;

    const root = document.documentElement;
    let lastTheme = root.getAttribute('data-theme') || 'light';
    let clearTimer = null;

    const observer = new MutationObserver(() => {
        const nextTheme = root.getAttribute('data-theme') || 'light';
        if (nextTheme === lastTheme) return;

        const phase = nextTheme === 'dark' ? 'sunset' : 'sunrise';
        lastTheme = nextTheme;

        backdrop.removeAttribute('data-sky-transition');
        void backdrop.offsetWidth;
        backdrop.setAttribute('data-sky-transition', phase);

        window.clearTimeout(clearTimer);
        clearTimer = window.setTimeout(() => {
            backdrop.removeAttribute('data-sky-transition');
        }, 950);
    });

    observer.observe(root, { attributes: true, attributeFilter: ['data-theme'] });
    window.akOnCleanup?.(() => {
        observer.disconnect();
        window.clearTimeout(clearTimer);
    });
})();
</script>
