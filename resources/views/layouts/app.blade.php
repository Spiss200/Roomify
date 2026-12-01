<!DOCTYPE html>
<html lang="id" class="scroll-smooth motion-reduce:scroll-auto">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <script>
        try {
            const storedMode = localStorage.getItem('theme_mode');
            const osDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            const wibHour = (new Date().getUTCHours() + 7) % 24;
            const autoDark = (wibHour >= 18 || wibHour < 6) || (!storedMode && osDark);
            const eff = (storedMode === 'dark' || storedMode === 'light') ? storedMode : (autoDark ? 'dark' : 'light');
            if (eff === 'dark') document.documentElement.classList.add('dark');
            document.querySelector('meta[name="color-scheme"]')?.setAttribute('content', eff);
        } catch (e) {}
    </script>
    <meta name="theme-color" content="#059669">
    <meta name="referrer" content="strict-origin-when-cross-origin">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Roomify Medan — Hotel Kurasi & Navigasi Semantik' }}</title>
    <meta name="description" content="{{ $description ?? 'Temukan dan pesan 312 hotel terkurasi di Kota Medan dengan pencarian semantik RDF/SPARQL dan panduan 24 landmark ikonik.' }}">

    <!-- Open Graph & Social Preview -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Roomify Medan">
    <meta property="og:locale" content="id_ID">
    <meta property="og:title" content="{{ $title ?? 'Roomify Medan — Hotel Kurasi & Navigasi Semantik' }}">
    <meta property="og:description" content="{{ $description ?? 'Temukan dan pesan 312 hotel terkurasi di Kota Medan dengan pencarian semantik RDF/SPARQL dan panduan 24 landmark ikonik.' }}">
    <meta property="og:image" content="{{ $ogImage ?? asset('favicon.svg') }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $title ?? 'Roomify Medan — Hotel Kurasi & Navigasi Semantik' }}">
    <meta name="twitter:description" content="{{ $description ?? 'Temukan dan pesan 312 hotel terkurasi di Kota Medan dengan pencarian semantik RDF/SPARQL dan panduan 24 landmark ikonik.' }}">
    <meta name="twitter:image" content="{{ $ogImage ?? asset('favicon.svg') }}">

    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('favicon.svg') }}">

    <!-- Google Fonts: Instrument Serif & Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&display=swap" rel="stylesheet">

    <!-- Font Awesome 6.5 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha384-t1nt8BQoYMLFN5p42tRAtuAAFQaCQODekUVeKKZrEnEyp4H2R0RHFz0KWpmj7i8g" crossorigin="anonymous" referrerpolicy="no-referrer">

    <!-- Tailwind CSS CDN & Design System Tokens -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                        serif: ['"Instrument Serif"', 'Georgia', 'serif'],
                    },
                    colors: {
                        navy: {
                            50:  '#f0f4f8',
                            100: '#d9e2ec',
                            200: '#bcccdc',
                            700: '#334e68',
                            800: '#102a43',
                            900: '#0f172a',
                            950: '#090d16',
                        },
                        brand: {
                            50:  '#ecfdf5',
                            100: '#d1fae5',
                            500: '#10b981',
                            600: '#059669',
                            700: '#047857',
                        }
                    }
                }
            }
        };

        function getAutoTimeTheme() {
            try {
                const str = new Intl.DateTimeFormat('en-US', { timeZone: 'Asia/Jakarta', hour: 'numeric', hour12: false }).format(new Date());
                const h = parseInt(str, 10);
                const hour = isNaN(h) ? new Date().getHours() : h;
                return (hour >= 6 && hour < 18) ? 'light' : 'dark';
            } catch (e) {
                const hour = (new Date().getUTCHours() + 7) % 24;
                return (hour >= 6 && hour < 18) ? 'light' : 'dark';
            }
        }

        function initTheme() {
            let mode = 'auto';
            try {
                if (localStorage.getItem('theme_user_override') === 'true' && !localStorage.getItem('theme_mode')) {
                    localStorage.removeItem('theme_user_override');
                    localStorage.setItem('theme_mode', 'auto');
                }
                mode = localStorage.getItem('theme_mode') || 'auto';
            } catch (e) {}

            const osPrefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            const effectiveTheme = (mode === 'auto') ? (getAutoTimeTheme() === 'dark' || osPrefersDark ? 'dark' : 'light') : mode;
            const isDark = effectiveTheme === 'dark';

            document.documentElement.classList.toggle('dark', isDark);
            document.querySelector('meta[name="color-scheme"]')?.setAttribute('content', isDark ? 'dark' : 'light');
            document.querySelector('meta[name="theme-color"]')?.setAttribute('content', isDark ? '#090d16' : '#059669');
        }

        function toggleTheme() {
            if (typeof window.cycleThemeMode === 'function') {
                window.cycleThemeMode();
            } else {
                const isDark = document.documentElement.classList.contains('dark');
                const nextMode = isDark ? 'light' : 'dark';
                try {
                    localStorage.setItem('theme_mode', nextMode);
                } catch (e) {}
                document.documentElement.classList.toggle('dark', nextMode === 'dark');
                document.querySelector('meta[name="color-scheme"]')?.setAttribute('content', nextMode);
                document.querySelector('meta[name="theme-color"]')?.setAttribute('content', nextMode === 'dark' ? '#090d16' : '#059669');
                window.dispatchEvent(new CustomEvent('roomify:theme-changed', { detail: { mode: nextMode, effective: nextMode } }));
            }
        }

        initTheme();

        if (window.matchMedia) {
            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
                if (typeof window.applyRoomifyTheme === 'function') {
                    window.applyRoomifyTheme();
                } else {
                    initTheme();
                }
            });
        }
        window.addEventListener('storage', (e) => {
            if (!e.key || e.key === 'theme_mode') {
                if (typeof window.applyRoomifyTheme === 'function') {
                    window.applyRoomifyTheme();
                } else {
                    initTheme();
                }
            }
        });
    </script>

    <!-- Alpine.js 3.x -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js" integrity="sha384-X9kJyAubVxnP0hcA+AMMs21U445qsnqhnUF8EBlEpP3a42Kh/JwWjlv2ZcvGfphb" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

    @stack('head')
</head>
<body class="bg-gray-50 dark:bg-gray-950 print:bg-white text-navy-900 dark:text-gray-100 font-sans leading-relaxed min-h-screen flex flex-col antialiased selection:bg-emerald-600 selection:text-white transition-colors duration-200 motion-reduce:transition-none">

    <!-- Skip to main content (A11y) -->
    <a href="#main-content"
       class="print:hidden sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[100] focus:px-4 focus:py-2 focus:rounded-full focus:bg-emerald-600 focus:text-white focus:text-sm focus:font-semibold focus:shadow-lg focus:outline-2 focus:outline-offset-2 focus:outline-white">
        Lewati ke konten utama
    </a>

    @php
        $isTransparentNav = filter_var(
            $transparentNav ?? (isset($attributes) ? $attributes->get('transparent-nav') : null) ?? request()->routeIs('home'),
            FILTER_VALIDATE_BOOLEAN
        );
        $currentNavActive = $navActive ?? (isset($attributes) ? $attributes->get('nav-active') : null) ?? (request()->routeIs('home') ? 'home' : 'dashboard');
    @endphp

    <!-- STICKY / OVERLAY TOP BAR: LIVE CLOCK & NAVBAR -->
    <div class="{{ $isTransparentNav ? 'fixed inset-x-0 top-0 z-50' : 'sticky top-0 z-50' }} print:hidden">
        <x-live-clock-bar />
        <x-navbar :active="$currentNavActive" :transparent="$isTransparentNav" />
    </div>

    <!-- CONTENT DINAMIS -->
    <main id="main-content" tabindex="-1" class="flex-1 focus:outline-none">
        {{ $slot ?? '' }}
        @yield('content')
    </main>

    <!-- FOOTER KONSISTEN -->
    <x-footer />

    <!-- Roomify AI Chatbot Concierge Component -->
    <x-ai-chat-widget />

    <script>
        (function () {
            const mq = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: no-preference)') : null;
            if (!mq || !mq.matches) return;

            const main = document.getElementById('main-content');
            if (main && typeof main.animate === 'function') {
                main.animate(
                    [{ opacity: 0, transform: 'translateY(6px)' }, { opacity: 1, transform: 'translateY(0)' }],
                    { duration: 260, easing: 'cubic-bezier(0.22, 1, 0.36, 1)', fill: 'none' }
                );
            }

            const targets = document.querySelectorAll('[data-reveal]');
            if (!targets.length || !('IntersectionObserver' in window)) return;

            const revealNow = (el) => {
                el.style.transition = 'opacity 420ms ease-out, transform 420ms ease-out';
                el.style.opacity = '1';
                el.style.transform = 'translateY(0)';
                el.addEventListener('transitionend', () => {
                    el.style.transition = '';
                    el.style.transform = '';
                }, { once: true });
            };

            const observer = new IntersectionObserver((entries, obs) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    revealNow(entry.target);
                    obs.unobserve(entry.target);
                });
            }, { threshold: 0.02, rootMargin: '0px 0px -24px 0px' });

            targets.forEach((el) => {
                const rect = el.getBoundingClientRect();
                if (rect.top > window.innerHeight * 0.92) {
                    el.style.opacity = '0';
                    el.style.transform = 'translateY(14px)';
                    observer.observe(el);
                }
            });

            mq.addEventListener?.('change', (ev) => {
                if (!ev.matches) {
                    observer.disconnect();
                    targets.forEach((el) => {
                        el.style.opacity = '';
                        el.style.transform = '';
                        el.style.transition = '';
                    });
                }
            });
        })();
    </script>

    @stack('scripts')
</body>
</html>
