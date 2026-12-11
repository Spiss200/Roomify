<!doctype html>
<html lang="id" prefix="schema: https://schema.org/ roomify: https://roomify.example/ontology# rdfs: http://www.w3.org/2000/01/rdf-schema#">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $seoTitle = 'Cari Hotel di Medan'
            . (request('landmark') ? ' Dekat ' . request('landmark') : '')
            . (request('q') ? ' — "' . request('q') . '"' : '')
            . ' | Roomify Medan';
        $seoDesc = 'Jelajahi 312 hotel terkurasi di Kota Medan'
            . (request('landmark') ? ' dekat ' . request('landmark') : '')
            . ' dengan integrasi SPARQL, skor semantik, perbandingan tarif, dan navigasi peta.';
    @endphp
    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDesc }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">

    <!-- Open Graph / RDFa & Social Metadata -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Roomify Medan">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDesc }}">
    <meta property="og:image" content="{{ asset('favicon.svg') }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $seoDesc }}">

    <!-- Google Fonts: Instrument Serif & Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha384-t1nt8BQoYMLFN5p42tRAtuAAFQaCQODekUVeKKZrEnEyp4H2R0RHFz0KWpmj7i8g" crossorigin="anonymous" referrerpolicy="no-referrer">

    <!-- Tailwind CDN -->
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
        }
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
                window.dispatchEvent(new CustomEvent('roomify:theme-changed', { detail: { mode: nextMode, effective: nextMode } }));
            }
        }
        initTheme();
        if (window.matchMedia) {
            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
                if (typeof window.applyRoomifyTheme === 'function') window.applyRoomifyTheme();
                else initTheme();
            });
        }
        window.addEventListener('storage', (e) => {
            if (!e.key || e.key === 'theme_mode') {
                if (typeof window.applyRoomifyTheme === 'function') window.applyRoomifyTheme();
                else initTheme();
            }
        });
    </script>
    @vite(['resources/js/app.js'])

    <style>
        /* Search Map Container */
        #search-map {
            width: 100%;
            height: 420px;
            border-radius: 16px;
            overflow: hidden;
        }

        /* Custom Scrollbar */
        .custom-scrollbar {
            scrollbar-width: thin;
            scrollbar-color: #cbd5e1 transparent;
        }
        html.dark .custom-scrollbar {
            scrollbar-color: #334155 transparent;
        }

        /* Top Loader Progress Bar */
        #top-loader {
            position: fixed;
            top: 0;
            left: 0;
            width: 0%;
            height: 3px;
            background: linear-gradient(90deg, #047857, #10b981);
            z-index: 99999;
            transition: width 0.25s ease;
        }

        @media (prefers-reduced-motion: reduce) {
            #top-loader { transition: none; }
        }

        /* Shimmer Effect for Skeleton Cards */
        @keyframes shimmer {
            100% { transform: translateX(100%); }
        }
        .shimmer-box {
            position: relative;
            overflow: hidden;
            background: #e5e7eb;
        }
        html.dark .shimmer-box {
            background: #1f2937;
        }
        .shimmer-box::after {
            position: absolute;
            inset: 0;
            transform: translateX(-100%);
            background: linear-gradient(90deg, rgba(255,255,255,0) 0, rgba(255,255,255,0.45) 50%, rgba(255,255,255,0) 100%);
            animation: shimmer 1.5s infinite;
            content: '';
        }
        @media (prefers-reduced-motion: reduce) {
            .shimmer-box::after { animation: none; }
        }
    </style>
</head>
<body class="bg-gray-50 dark:bg-gray-950 text-navy-900 dark:text-gray-100 font-sans antialiased min-h-screen flex flex-col">
    <!-- Top Progress Bar -->
    <div id="top-loader"></div>

    <!-- ============================================================
         STICKY TOP BAR: GLASS NAVBAR
    ============================================================ -->
    <div class="sticky top-0 z-50">
        <x-live-clock-bar />
        <x-navbar active="search" />
    </div>

    <!-- ============================================================
         MAIN CONTENT
    ============================================================ -->
    <main class="w-[92%] max-w-[1536px] mx-auto py-8">

        <!-- Page Header -->
        <header class="mb-6 flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-5 border-b border-gray-100 dark:border-gray-800">
            <div>
                <div class="flex items-center gap-2 mb-1.5">
                    <span class="h-px w-6 bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>
                    <span class="text-xs font-semibold text-emerald-700 dark:text-emerald-400 uppercase tracking-widest">Kurasi Pencarian</span>
                </div>
                <h1 class="font-serif text-3xl sm:text-4xl font-normal tracking-tight text-navy-900 dark:text-white">
                    Hotel di <span class="italic text-emerald-700 dark:text-emerald-400">Medan</span>
                </h1>
                @if(request('q') || ($selectedLandmark ?? request('landmark')))
                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                        @if(request('q'))<span class="font-semibold text-navy-900 dark:text-white">"{{ request('q') }}"</span>@endif
                        @if($selectedLandmark ?? request('landmark')) &middot; Dekat <span class="font-semibold text-navy-900 dark:text-white">{{ $selectedLandmark ?? request('landmark') }}</span>@endif
                    </p>
                @endif
                @if(!empty($selectedLandmark))
                    <p class="text-xs text-emerald-700 dark:text-emerald-400 font-medium mt-1">
                        Menampilkan hotel terdekat dari <span class="font-semibold">{{ $selectedLandmark }}</span>
                    </p>
                @endif
            </div>

            <!-- Result Count Badge & Controls -->
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                @if(\App\Services\FusekiClient::isFallbackActive())
                    <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full text-xs font-semibold bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800" role="status">
                        <i class="fa-solid fa-database text-[10px]" aria-hidden="true"></i>
                        <span>hasil dari data cadangan</span>
                    </span>
                @endif
                <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-sm font-semibold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/80 shadow-xs">
                    <i class="fa-solid fa-hotel text-emerald-600 dark:text-emerald-400" aria-hidden="true"></i>
                    <span id="hotel-count-badge">{{ count($hotels ?? []) }}</span> Hotel Ditemukan
                </div>
                <!-- Mobile Filter Toggle Button -->
                <button type="button" onclick="toggleMobileFilter()" class="lg:hidden inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold shadow-sm transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2">
                    <i class="fa-solid fa-sliders text-[11px]" aria-hidden="true"></i>
                    <span>Filter</span>
                </button>
                <!-- Toggle Map Button -->
                <button type="button" onclick="toggleMap()" id="map-toggle-btn" class="hidden sm:inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-xs font-semibold text-navy-900 dark:text-gray-200 hover:border-emerald-500 hover:text-emerald-700 dark:hover:text-emerald-400 transition motion-reduce:transition-none shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2">
                    <i class="fa-solid fa-map-location-dot text-emerald-600 dark:text-emerald-400" aria-hidden="true"></i>
                    <span id="map-toggle-label">Sembunyikan Peta</span>
                </button>
            </div>
        </header>

        @if(!($rawMode ?? false) && (!empty($detectedLandmark) || !empty($resolved['corrected_from']) || !empty($resolved['entities'])))
            <div class="mb-5 flex flex-wrap items-center gap-2.5 text-xs" role="status" aria-live="polite">
                @if(!empty($detectedLandmark))
                    <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-emerald-50 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-200 border border-emerald-200 dark:border-emerald-800 font-semibold">
                        <i class="fa-solid fa-wand-magic-sparkles text-emerald-600 dark:text-emerald-400" aria-hidden="true"></i>
                        <span>Terdeteksi: Landmark {{ $detectedLandmark['label'] }}</span>
                        <a href="{{ route('search', array_merge(request()->except('landmark', 'page'), ['raw' => '1'])) }}"
                           aria-label="Hapus deteksi landmark {{ $detectedLandmark['label'] }}"
                           class="ml-1 inline-flex items-center justify-center w-4 h-4 rounded-full bg-emerald-200/80 dark:bg-emerald-800 hover:bg-emerald-300 dark:hover:bg-emerald-700 text-emerald-900 dark:text-emerald-100 transition-colors focus-visible:outline-2 focus-visible:outline-emerald-600">
                            <span aria-hidden="true">&times;</span>
                        </a>
                    </span>
                @endif

                @foreach(($resolved['facilities'] ?? []) as $detFac)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-sky-50 dark:bg-sky-950/60 text-sky-800 dark:text-sky-200 border border-sky-200 dark:border-sky-800 font-semibold">
                        <i class="fa-solid fa-check text-[10px]" aria-hidden="true"></i>
                        <span>Fasilitas: {{ $detFac['label'] ?? $detFac['id'] }}</span>
                    </span>
                @endforeach

                @if(!empty($resolved['corrected_from']) && !empty($resolved['corrected_to']))
                    <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-200 border border-amber-200 dark:border-amber-800">
                        <span>Menampilkan hasil untuk <strong class="font-semibold">{{ $resolved['corrected_to'] }}</strong>.</span>
                        <a href="{{ route('search', array_merge(request()->except('page'), ['raw' => '1'])) }}"
                           class="underline font-semibold hover:text-amber-950 dark:hover:text-amber-100 focus-visible:outline-2 focus-visible:outline-amber-600 rounded">
                            Tetap cari {{ $resolved['corrected_from'] }}?
                        </a>
                    </span>
                @endif

                <a href="{{ route('search', array_merge(request()->except('landmark', 'page'), ['raw' => '1'])) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300 hover:border-emerald-500 hover:text-emerald-700 dark:hover:text-emerald-300 font-medium transition-colors focus-visible:outline-2 focus-visible:outline-emerald-600">
                    <i class="fa-solid fa-font text-[10px]" aria-hidden="true"></i>
                    <span>Cari sebagai teks biasa</span>
                </a>
            </div>
        @endif

        <!-- Landmark Quick Filter Rail (All 24 Landmarks) -->
        <nav aria-label="Filter cepat landmark" class="mb-6 overflow-x-auto pb-2 flex items-center gap-2 scrollbar-none">
            <span class="text-xs font-semibold text-gray-600 dark:text-gray-400 shrink-0 uppercase tracking-wider mr-1">
                <i class="fa-solid fa-location-dot text-emerald-600 dark:text-emerald-400 mr-1" aria-hidden="true"></i> Landmark:
            </span>
            <a href="{{ route('search', array_merge(request()->except('landmark', 'page'), ['landmark' => ''])) }}"
               class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 {{ !($selectedLandmark ?? request('landmark')) ? 'bg-emerald-700 text-white shadow-sm' : 'bg-white dark:bg-gray-900 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-gray-700 hover:border-emerald-500 hover:text-emerald-700' }}">
                Semua (24)
            </a>
            @foreach($landmarks ?? [] as $lm)
            <a href="{{ route('search', array_merge(request()->except('landmark', 'page'), ['landmark' => $lm['nama']])) }}"
               class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 {{ ($selectedLandmark ?? request('landmark')) == $lm['nama'] ? 'bg-emerald-700 text-white shadow-sm' : 'bg-white dark:bg-gray-900 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-gray-700 hover:border-emerald-500 hover:text-emerald-700' }}">
                {{ $lm['nama'] }}
            </a>
            @endforeach
            <a href="{{ route('landmark.index') }}"
               class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition motion-reduce:transition-none bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-300 dark:border-amber-800 hover:bg-amber-100 flex items-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500">
                <i class="fa-solid fa-compass text-amber-600 dark:text-amber-400 text-[11px]" aria-hidden="true"></i> Direktori 24 Landmark &rarr;
            </a>
        </nav>

        <!-- Two-Panel Layout -->
        <div class="flex flex-col lg:flex-row gap-7">

            <!-- Backdrop for Mobile Offcanvas Filter -->
            <div id="filter-backdrop" onclick="toggleMobileFilter(true)"
                 class="fixed inset-0 bg-navy-900/60 backdrop-blur-sm z-40 hidden transition-opacity motion-reduce:transition-none lg:hidden" aria-hidden="true"></div>

            <!-- =====================================================
                 LEFT: SMART FILTER SIDEBAR (MOBILE OFFCANVAS & DESKTOP STICKY)
            ===================================================== -->
            <aside id="filter-aside" aria-label="Filter pencarian hotel"
                   class="fixed inset-y-0 right-0 z-50 w-full sm:w-96 max-w-[88vw] translate-x-full transition-transform duration-300 ease-in-out motion-reduce:transition-none lg:translate-x-0 lg:sticky lg:top-24 lg:self-start lg:z-10 lg:w-72 xl:w-80 lg:shrink-0 lg:max-h-[calc(100vh-7rem)] lg:overflow-y-auto overflow-y-auto bg-white dark:bg-gray-900 lg:rounded-2xl lg:border lg:border-gray-100 dark:lg:border-gray-800 shadow-2xl lg:shadow-sm custom-scrollbar">
                <form action="{{ url('/search') }}" method="GET" id="search-filter-form"
                      class="p-5 space-y-5">

                    <!-- Hidden Geolocation Coordinates for Real-Time Distance Filter -->
                    <input type="hidden" name="user_lat" id="filter-user-lat" value="{{ request('user_lat', $userLat ?? '') }}">
                    <input type="hidden" name="user_lng" id="filter-user-lng" value="{{ request('user_lng', $userLng ?? '') }}">

                    <!-- Sidebar Header -->
                    <div class="flex items-center justify-between pb-3.5 border-b border-gray-100 dark:border-gray-800">
                        <div class="flex items-center gap-2.5">
                            <div class="w-7 h-7 rounded-full flex items-center justify-center bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                                <i class="fa-solid fa-sliders text-xs" aria-hidden="true"></i>
                            </div>
                            <h2 class="font-serif text-lg text-navy-900 dark:text-white tracking-tight">Filter Pencarian</h2>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="{{ url('/search') }}" class="text-xs text-emerald-700 hover:text-emerald-800 dark:text-emerald-400 dark:hover:text-emerald-300 font-semibold inline-flex items-center gap-1 hover:underline rounded-full px-2 py-0.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500">
                                <i class="fa-solid fa-rotate-left text-[10px]" aria-hidden="true"></i> Reset
                            </a>
                            <button type="button" onclick="toggleMobileFilter(true)" class="lg:hidden text-gray-500 hover:text-navy-900 dark:text-gray-400 dark:hover:text-white p-1.5 rounded-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500" aria-label="Tutup Filter">
                                <i class="fa-solid fa-xmark text-base" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Filter 1: Keyword + Auto-Suggest (/suggest) -->
                    <div class="space-y-1.5 relative"
                         x-data="{
                             query: @js(request('q', '')),
                             suggestions: [],
                             open: false,
                             loading: false,
                             activeIdx: -1,
                             abortCtrl: null,
                             async fetchSuggest() {
                                 const term = this.query.trim();
                                 if (term.length < 3) {
                                     this.suggestions = [];
                                     this.open = false;
                                     return;
                                 }
                                 if (this.abortCtrl) this.abortCtrl.abort();
                                 this.abortCtrl = new AbortController();
                                 this.loading = true;
                                 try {
                                     const res = await fetch('/suggest?q=' + encodeURIComponent(term), { signal: this.abortCtrl.signal });
                                     const data = await res.json();
                                     this.suggestions = Array.isArray(data) ? data : [];
                                     this.open = this.suggestions.length > 0;
                                     this.activeIdx = -1;
                                 } catch (err) {
                                     if (err.name !== 'AbortError') {
                                         this.suggestions = [];
                                         this.open = false;
                                     }
                                 } finally {
                                     this.loading = false;
                                 }
                             },
                             selectSuggestion(item) {
                                 const label = typeof item === 'string' ? item : (item?.label || '');
                                 this.query = label;
                                 this.open = false;
                                 this.$nextTick(() => document.getElementById('search-filter-form')?.submit());
                             }
                         }"
                         x-on:click.outside="open = false">
                        <label for="q" class="flex items-center justify-between text-[11px] font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">
                            <span class="flex items-center gap-1.5">
                                <i class="fa-solid fa-magnifying-glass text-emerald-600 dark:text-emerald-400 text-[10px]" aria-hidden="true"></i> Kata Kunci
                            </span>
                            <span x-show="loading" x-cloak class="text-[10px] font-normal normal-case text-emerald-700 dark:text-emerald-400">Mencari...</span>
                        </label>
                        <div class="relative">
                            <input type="text" id="q" name="q" x-model="query"
                                   x-on:input.debounce.200ms="fetchSuggest()"
                                   x-on:focus="if (suggestions.length) open = true"
                                   x-on:keydown.arrow-down.prevent="if (open && suggestions.length) activeIdx = (activeIdx + 1) % suggestions.length"
                                   x-on:keydown.arrow-up.prevent="if (open && suggestions.length) activeIdx = (activeIdx - 1 + suggestions.length) % suggestions.length"
                                   x-on:keydown.enter="if (open && activeIdx >= 0 && suggestions[activeIdx]) { $event.preventDefault(); selectSuggestion(suggestions[activeIdx]); }"
                                   x-on:keydown.escape="open = false"
                                   role="combobox"
                                   aria-autocomplete="list"
                                   aria-controls="q-suggest-list"
                                   :aria-expanded="open.toString()"
                                   :aria-activedescendant="activeIdx >= 0 ? 'q-suggest-opt-' + activeIdx : null"
                                   autocomplete="off" autocorrect="off" autocapitalize="none" spellcheck="false"
                                   placeholder="Nama hotel, jalan, landmark, fasilitas..."
                                   class="w-full bg-gray-50 dark:bg-gray-800/80 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 pl-9 pr-8 text-xs text-navy-900 dark:text-gray-100 placeholder-gray-500 dark:placeholder-gray-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:border-transparent transition motion-reduce:transition-none">
                            <i class="fa-solid fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 dark:text-gray-400 text-[11px]" aria-hidden="true"></i>
                            <button type="button" x-show="query.length > 0" x-cloak
                                    x-on:click="query = ''; suggestions = []; open = false; $refs && $el.previousElementSibling?.previousElementSibling?.focus()"
                                    aria-label="Hapus kata kunci"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-500 hover:text-navy-900 dark:text-gray-400 dark:hover:text-white p-0.5 rounded focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500">
                                <i class="fa-solid fa-xmark text-[11px]" aria-hidden="true"></i>
                            </button>
                        </div>
                        <ul id="q-suggest-list" x-show="open && suggestions.length > 0" x-cloak
                            role="listbox" aria-label="Saran pencarian semantik"
                            class="absolute left-0 right-0 top-full mt-1.5 z-30 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-2xl shadow-xl py-1.5 max-h-64 overflow-y-auto">
                            <template x-for="(item, idx) in suggestions" :key="(item.type || 'item') + '-' + (item.id || idx)">
                                <li :id="'q-suggest-opt-' + idx" role="option" :aria-selected="(activeIdx === idx).toString()">
                                    <button type="button"
                                            x-on:click="selectSuggestion(item)"
                                            x-on:mouseenter="activeIdx = idx"
                                            :class="activeIdx === idx ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300' : 'text-navy-900 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800'"
                                            class="w-full text-left px-3 py-2 text-xs flex items-start gap-2.5 transition motion-reduce:transition-none focus-visible:outline-none focus-visible:bg-emerald-50">
                                        <i class="fa-solid mt-0.5 text-[11px] shrink-0 text-emerald-600 dark:text-emerald-400"
                                           :class="item.type === 'landmark' ? 'fa-landmark' : (item.type === 'facility' ? 'fa-concierge-bell' : (item.type === 'street' ? 'fa-road' : 'fa-hotel'))"
                                           aria-hidden="true"></i>
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-[10px] font-semibold text-amber-700 dark:text-amber-300"
                                                  x-show="item.corrected"
                                                  x-text="'Mungkin maksud Anda: ' + item.label"></span>
                                            <span class="flex items-center justify-between gap-2">
                                                <span class="truncate font-semibold" x-text="item.label || item"></span>
                                                <span class="shrink-0 px-1.5 py-0.5 rounded-full text-[9px] font-semibold uppercase bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300"
                                                      x-text="item.type === 'landmark' ? 'Landmark' : (item.type === 'facility' ? 'Fasilitas' : (item.type === 'street' ? 'Jalan' : 'Hotel'))"></span>
                                            </span>
                                            <span class="block text-[10px] text-gray-500 dark:text-gray-400 truncate"
                                                  x-show="item.sublabel"
                                                  x-text="item.sublabel"></span>
                                        </span>
                                    </button>
                                </li>
                            </template>
                        </ul>
                    </div>

                    <!-- Filter 2: Landmark (with instant map pan) -->
                    <div class="space-y-1.5">
                        <label for="landmark" class="flex items-center gap-1.5 text-[11px] font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">
                            <i class="fa-solid fa-map-pin text-emerald-600 dark:text-emerald-400 text-[10px]" aria-hidden="true"></i> Dekat Landmark
                        </label>
                        <div class="relative">
                            <select id="landmark" name="landmark" onchange="focusLandmarkDropdown(this.value)"
                                    class="w-full bg-gray-50 dark:bg-gray-800/80 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 pr-8 text-xs text-navy-900 dark:text-gray-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:border-transparent transition motion-reduce:transition-none appearance-none">
                                <option value="">Semua Landmark Medan (24 Lokasi)</option>
                                @if(($selectedLandmark ?? '') === 'USU')
                                    <option value="USU" selected>USU (Kampus)</option>
                                @endif
                                @foreach($landmarks ?? [] as $lm)
                                    <option value="{{ $lm['nama'] }}" {{ ($selectedLandmark ?? request('landmark')) == $lm['nama'] ? 'selected' : '' }}>
                                        {{ $lm['nama'] }} ({{ $lm['kat'] ?? 'Landmark' }})
                                    </option>
                                @endforeach
                            </select>
                            <i class="fa-solid fa-chevron-down absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 dark:text-gray-400 text-[10px] pointer-events-none" aria-hidden="true"></i>
                        </div>
                    </div>

                    <!-- Filter 3: Star Rating (Fieldset Radio Group) -->
                    <fieldset class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <legend class="flex items-center gap-1.5 text-[11px] font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">
                                <i class="fa-solid fa-star text-amber-500 text-[10px]" aria-hidden="true"></i> Bintang Hotel
                            </legend>
                            @if(request('rating'))
                                <a href="{{ route('search', request()->except('rating')) }}" class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 rounded">Semua</a>
                            @endif
                        </div>
                        <div class="grid grid-cols-5 gap-1.5">
                            @foreach([1,2,3,4,5] as $star)
                                <label class="cursor-pointer">
                                    <input type="radio" name="rating" value="{{ $star }}" class="sr-only peer" {{ request('rating') == $star ? 'checked' : '' }}>
                                    <span class="block text-center py-1.5 rounded-full border border-gray-200 dark:border-gray-700 text-xs font-semibold text-gray-700 dark:text-gray-300 peer-checked:border-emerald-600 peer-checked:bg-emerald-50 dark:peer-checked:bg-emerald-950/60 peer-checked:text-emerald-800 dark:peer-checked:text-emerald-300 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-500 hover:border-emerald-400 transition motion-reduce:transition-none">
                                        {{ $star }}&#9733;
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <!-- Filter 4: Price Range Slider (Alpine.js + Native Range) -->
                    <div class="space-y-2.5"
                         x-data="{
                             minPrice: @js((string) request('price_min', '')),
                             maxPrice: @js((string) request('price_max', request('max_price', ''))),
                             sliderMax: @js(request('price_max', request('max_price')) !== null && request('price_max', request('max_price')) !== '' ? min(3000000, max(100000, (int) request('price_max', request('max_price')))) : 3000000),
                             formatRp(v) {
                                 const n = Number(v || 0);
                                 return 'Rp ' + n.toLocaleString('id-ID');
                             },
                             syncFromSlider() {
                                 this.maxPrice = this.sliderMax >= 3000000 ? '' : String(this.sliderMax);
                             },
                             syncFromMaxInput() {
                                 if (this.maxPrice === '' || this.maxPrice === null) {
                                     this.sliderMax = 3000000;
                                 } else {
                                     const val = Number(this.maxPrice);
                                     if (!Number.isNaN(val)) {
                                         this.sliderMax = Math.min(3000000, Math.max(100000, val));
                                     }
                                 }
                             },
                             applyPreset(minVal, maxVal) {
                                 this.minPrice = minVal ? String(minVal) : '';
                                 this.maxPrice = maxVal ? String(maxVal) : '';
                                 this.sliderMax = maxVal ? Math.min(3000000, Math.max(100000, maxVal)) : 3000000;
                             }
                         }">
                        <div class="flex items-center justify-between gap-2">
                            <label for="price-max-slider" class="flex items-center gap-1.5 text-[11px] font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">
                                <i class="fa-solid fa-tag text-emerald-600 dark:text-emerald-400 text-[10px]" aria-hidden="true"></i> Batas Harga / Malam
                            </label>
                            <span class="text-xs font-semibold text-emerald-700 dark:text-emerald-400 tabular-nums"
                                  x-text="sliderMax >= 3000000 && maxPrice === '' ? 'Semua Harga' : '&le; ' + formatRp(maxPrice || sliderMax)"></span>
                        </div>

                        <div class="space-y-1">
                            <input type="range" id="price-max-slider"
                                   min="100000" max="3000000" step="50000"
                                   x-model.number="sliderMax"
                                   x-on:input="syncFromSlider()"
                                   :aria-valuetext="sliderMax >= 3000000 ? 'Semua harga hingga 3 juta rupiah per malam' : 'Maksimal ' + formatRp(sliderMax) + ' per malam'"
                                   class="w-full h-2 rounded-full bg-gray-200 dark:bg-gray-700 accent-emerald-600 dark:accent-emerald-500 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2">
                            <div class="flex items-center justify-between text-[11px] text-gray-600 dark:text-gray-400 tabular-nums">
                                <span>Rp 100rb</span>
                                <span>Rp 1,5jt</span>
                                <span>Rp 3jt+</span>
                            </div>
                        </div>

                        <!-- Quick Budget Presets -->
                        <div class="flex flex-wrap gap-1.5" role="group" aria-label="Preset rentang harga">
                            <button type="button" x-on:click="applyPreset('', 350000)"
                                    :class="minPrice === '' && maxPrice === '350000' ? 'bg-emerald-700 text-white border-emerald-700' : 'bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:border-emerald-500'"
                                    class="px-2.5 py-1 rounded-full border text-[11px] font-medium transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500">
                                &le; 350rb
                            </button>
                            <button type="button" x-on:click="applyPreset(350000, 750000)"
                                    :class="minPrice === '350000' && maxPrice === '750000' ? 'bg-emerald-700 text-white border-emerald-700' : 'bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:border-emerald-500'"
                                    class="px-2.5 py-1 rounded-full border text-[11px] font-medium transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500">
                                350rb–750rb
                            </button>
                            <button type="button" x-on:click="applyPreset(750000, '')"
                                    :class="minPrice === '750000' && maxPrice === '' ? 'bg-emerald-700 text-white border-emerald-700' : 'bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:border-emerald-500'"
                                    class="px-2.5 py-1 rounded-full border text-[11px] font-medium transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500">
                                &gt; 750rb
                            </button>
                        </div>

                        <!-- Exact Min & Max Inputs -->
                        <div class="grid grid-cols-2 gap-2 pt-0.5">
                            <div>
                                <label for="price_min" class="block text-[11px] font-medium text-gray-600 dark:text-gray-400 mb-1">Harga Min (Rp)</label>
                                <input type="number" id="price_min" name="price_min" min="0" step="50000"
                                       x-model="minPrice"
                                       placeholder="Min (Rp)"
                                       class="w-full bg-gray-50 dark:bg-gray-800/80 border border-gray-200 dark:border-gray-700 rounded-xl px-2.5 py-1.5 text-xs text-navy-900 dark:text-gray-100 placeholder-gray-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 transition motion-reduce:transition-none">
                            </div>
                            <div>
                                <label for="price_max" class="block text-[11px] font-medium text-gray-600 dark:text-gray-400 mb-1">Harga Maks (Rp)</label>
                                <input type="number" id="price_max" name="price_max" min="0" step="50000"
                                       x-model="maxPrice"
                                       x-on:input="syncFromMaxInput()"
                                       placeholder="Maks (Rp)"
                                       class="w-full bg-gray-50 dark:bg-gray-800/80 border border-gray-200 dark:border-gray-700 rounded-xl px-2.5 py-1.5 text-xs text-navy-900 dark:text-gray-100 placeholder-gray-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 transition motion-reduce:transition-none">
                            </div>
                        </div>
                    </div>

                    <!-- Filter 4b: Hanya Hotel dengan Harga -->
                    <div>
                        <label for="with_price" class="flex items-center gap-2 cursor-pointer text-xs font-medium text-gray-700 dark:text-gray-300">
                            <input type="checkbox" id="with_price" name="with_price" value="1" {{ request('with_price') || request('has_price') == '1' ? 'checked' : '' }}
                                   class="w-4 h-4 rounded border-gray-300 dark:border-gray-600 accent-emerald-600 dark:accent-emerald-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500">
                            <span>Hanya hotel dengan tarif tersedia</span>
                        </label>
                    </div>

                    <!-- Filter 5: Facilities with Live Count (Fieldset + Accordion) -->
                    @php
                        $selectedFacilities = (array) request('facilities', []);
                        $facilityList = [
                            ['WiFi',         'fa-wifi',           'WiFi',    'wifi'],
                            ['Kolam Renang', 'fa-water-ladder',   'Kolam',   'kolam'],
                            ['AC',           'fa-snowflake',      'AC',      'ac'],
                            ['Sarapan',      'fa-mug-saucer',     'Sarapan', 'sarapan'],
                            ['Gym',          'fa-dumbbell',       'Gym',     'gym'],
                            ['Parkir',       'fa-square-parking', 'Parkir',  'parkir'],
                            ['Spa',          'fa-spa',            'Spa',     'spa'],
                            ['Restaurant',   'fa-utensils',       'Resto',   'resto'],
                        ];
                        $facCounts = [];
                        foreach ($facilityList as [$fVal, $fIcon, $fLabel, $fNeedle]) {
                            $facCounts[$fVal] = 0;
                        }
                        foreach ($hotels ?? [] as $hItem) {
                            $rawFacs = $hItem['fasilitas'] ?? [];
                            $facHaystack = mb_strtolower(is_array($rawFacs) ? implode(' ', $rawFacs) : (string) $rawFacs);
                            foreach ($facilityList as [$fVal, $fIcon, $fLabel, $fNeedle]) {
                                if ($facHaystack !== '' && (str_contains($facHaystack, mb_strtolower($fVal)) || str_contains($facHaystack, $fNeedle))) {
                                    $facCounts[$fVal]++;
                                }
                            }
                        }
                    @endphp
                    <details class="group text-xs" open>
                        <summary class="flex items-center justify-between font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider text-[11px] cursor-pointer py-1 select-none rounded focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500">
                            <span class="flex items-center gap-1.5">
                                <i class="fa-solid fa-concierge-bell text-emerald-600 dark:text-emerald-400 text-[10px]" aria-hidden="true"></i>
                                Fasilitas {{ count($selectedFacilities) ? '('.count($selectedFacilities).')' : '' }}
                            </span>
                            <i class="fa-solid fa-chevron-down text-[9px] text-gray-500 dark:text-gray-400 group-open:rotate-180 transition motion-reduce:transition-none" aria-hidden="true"></i>
                        </summary>
                        <fieldset class="pt-2">
                            <legend class="sr-only">Pilih fasilitas hotel</legend>
                            <div class="grid grid-cols-1 gap-1.5">
                                @foreach($facilityList as [$val, $icon, $label, $needle])
                                    @php $isChecked = in_array($val, $selectedFacilities); @endphp
                                    <label class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-xl border cursor-pointer transition motion-reduce:transition-none {{ $isChecked ? 'border-emerald-500 bg-emerald-50 dark:bg-emerald-950/60' : 'border-gray-200 dark:border-gray-700 hover:border-emerald-400 hover:bg-gray-50 dark:hover:bg-gray-800/60' }}">
                                        <span class="flex items-center gap-2 min-w-0">
                                            <input type="checkbox" name="facilities[]" value="{{ $val }}"
                                                   {{ $isChecked ? 'checked' : '' }}
                                                   class="shrink-0 w-3.5 h-3.5 rounded border-gray-300 dark:border-gray-600 accent-emerald-600 dark:accent-emerald-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500">
                                            <i class="fa-solid {{ $icon }} text-emerald-600 dark:text-emerald-400 text-[11px] shrink-0" aria-hidden="true"></i>
                                            <span class="text-xs font-medium text-navy-900 dark:text-gray-200 truncate">{{ $label }}</span>
                                        </span>
                                        <span class="shrink-0 px-2 py-0.5 rounded-full text-[11px] font-semibold tabular-nums {{ $isChecked ? 'bg-emerald-700 text-white' : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300' }}">
                                            {{ $facCounts[$val] ?? 0 }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    </details>

                    <!-- Filter 6: Sort -->
                    <div class="space-y-1.5">
                        <label for="sort" class="flex items-center gap-1.5 text-[11px] font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">
                            <i class="fa-solid fa-arrow-up-wide-short text-emerald-600 dark:text-emerald-400 text-[10px]" aria-hidden="true"></i> Urutkan
                        </label>
                        <div class="relative">
                            <select id="sort" name="sort"
                                    class="w-full bg-gray-50 dark:bg-gray-800/80 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 pr-8 text-xs text-navy-900 dark:text-gray-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:border-transparent transition motion-reduce:transition-none appearance-none">
                                <option value=""           {{ !request('sort') ? 'selected' : '' }}>Relevansi</option>
                                <option value="terdekat"   {{ request('sort') == 'terdekat' ? 'selected' : '' }}>Terdekat dari Lokasi Saya</option>
                                <option value="harga_asc"  {{ request('sort') == 'harga_asc' ? 'selected' : '' }}>Harga Terendah</option>
                                <option value="harga_desc" {{ request('sort') == 'harga_desc' ? 'selected' : '' }}>Harga Tertinggi</option>
                                <option value="rating"     {{ request('sort') == 'rating' ? 'selected' : '' }}>Rating Tertinggi</option>
                                <option value="nama"       {{ request('sort') == 'nama' ? 'selected' : '' }}>Nama A–Z</option>
                            </select>
                            <i class="fa-solid fa-chevron-down absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 dark:text-gray-400 text-[10px] pointer-events-none" aria-hidden="true"></i>
                        </div>
                    </div>

                    <!-- Apply Button (Always within reach) -->
                    <div class="pt-1">
                        <button type="submit"
                                class="w-full bg-emerald-700 hover:bg-emerald-800 text-white font-semibold py-2.5 px-4 rounded-full text-xs shadow-sm hover:shadow-md flex items-center justify-center gap-2 transition motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2">
                            <i class="fa-solid fa-filter text-[11px]" aria-hidden="true"></i>
                            Terapkan Filter
                        </button>
                    </div>

                    <!-- Saved Presets (Compact) -->
                    <div class="pt-3 border-t border-gray-100 dark:border-gray-800 space-y-2">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider text-[11px] flex items-center gap-1.5">
                                <i class="fa-regular fa-bookmark text-emerald-600 dark:text-emerald-400" aria-hidden="true"></i> Preset
                            </span>
                            <button type="button" onclick="saveCurrentFilterPreset()" class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 rounded px-1">
                                + Simpan
                            </button>
                        </div>
                        <div id="saved-presets-list" class="flex flex-wrap gap-1.5 text-xs">
                            <!-- Populated from localStorage -->
                        </div>
                    </div>
                </form>
            </aside>

            <!-- =====================================================
                 RIGHT: MAP + HOTEL CARDS
            ===================================================== -->
            <div class="flex-1 min-w-0 space-y-6">

                <!-- Mandatory / Proactive Location Request Banner -->
                <div id="location-prompt-banner" class="rounded-2xl p-4 sm:p-5 border border-emerald-200/80 dark:border-emerald-800/70 bg-emerald-50/70 dark:bg-emerald-950/30 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-full bg-emerald-700 text-white flex items-center justify-center shrink-0 shadow-sm" aria-hidden="true">
                            <i class="fa-solid fa-location-crosshairs text-base"></i>
                        </div>
                        <div>
                            <h3 class="text-xs sm:text-sm font-semibold text-navy-900 dark:text-white flex items-center gap-2">
                                <span>Aktifkan Lokasi Anda untuk Navigasi Terdekat</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] bg-emerald-700 text-white font-semibold uppercase tracking-wide">GPS</span>
                            </h3>
                            <p class="text-[11px] sm:text-xs text-gray-600 dark:text-gray-300 mt-0.5">
                                Roomify menampilkan urutan hotel terdekat dan navigasi rute langsung dari posisi Anda saat ini.
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 self-stretch sm:self-auto shrink-0">
                        <button type="button" onclick="detectUserLocation()" class="w-full sm:w-auto px-4 py-2 rounded-full bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold shadow-sm transition-colors motion-reduce:transition-none flex items-center justify-center gap-1.5">
                            <i class="fa-solid fa-crosshairs text-[11px]" aria-hidden="true"></i>
                            <span>Izinkan Lokasi Saya</span>
                        </button>
                    </div>
                </div>

                <!-- GOOGLE MAP SECTION -->
                <div id="map-section" class="rounded-2xl overflow-hidden border border-gray-100 dark:border-gray-800 shadow-sm bg-white dark:bg-gray-900">
                    <!-- Map Header -->
                    <div class="flex items-center justify-between px-5 py-3.5 bg-navy-900 text-white">
                        <div class="flex items-center gap-2.5">
                            <i class="fa-solid fa-map-location-dot text-emerald-400 text-sm" aria-hidden="true"></i>
                            <span class="font-serif text-lg text-white">Peta Hotel Medan</span>
                            <span class="text-gray-300 text-xs font-medium">&middot; {{ count($hotels ?? []) }} lokasi</span>
                        </div>
                        <div class="flex items-center gap-2.5">
                            <button type="button" onclick="detectUserLocation()" id="btn-detect-loc" class="px-3.5 py-1.5 rounded-full bg-white/10 hover:bg-emerald-700 text-white text-xs font-semibold border border-white/15 flex items-center gap-1.5 transition-colors motion-reduce:transition-none">
                                <i class="fa-solid fa-location-crosshairs text-[11px]" aria-hidden="true"></i>
                                <span>Lokasi Saya</span>
                            </button>
                            <div class="flex items-center gap-1.5 pl-2.5 border-l border-white/15">
                                <span class="w-2 h-2 rounded-full bg-emerald-400 motion-safe:animate-pulse" aria-hidden="true"></span>
                                <span class="text-emerald-300 text-xs font-medium">Live</span>
                            </div>
                        </div>
                    </div>

                    <!-- Live Route Navigation Info Bar -->
                    <div id="map-route-bar" class="hidden px-4 py-2.5 bg-navy-950 text-white text-xs flex flex-wrap items-center justify-between gap-2 border-b border-white/10">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="w-2 h-2 rounded-full bg-emerald-400 motion-safe:animate-ping" aria-hidden="true"></span>
                            <span class="font-semibold text-emerald-300">Rute Aktif:</span>
                            <span id="map-route-destination" class="font-bold text-white truncate max-w-[160px] sm:max-w-xs">Hotel Tujuan</span>
                            <span id="map-route-stats" class="px-2.5 py-0.5 rounded-full bg-white/10 text-[11px] font-semibold text-emerald-300">0 km &middot; 0 mnt</span>
                            <span id="map-route-engine-badge" class="px-2.5 py-0.5 rounded-full bg-emerald-700 text-[10px] font-semibold text-white">OSRM Engine</span>
                        </div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <button type="button" onclick="toggleRouteSteps()" class="px-3 py-1 rounded-full bg-emerald-700 hover:bg-emerald-600 text-white text-[11px] font-semibold transition-colors flex items-center gap-1">
                                <i class="fa-solid fa-diamond-turn-right" aria-hidden="true"></i> <span id="btn-steps-label">Petunjuk Belokan</span>
                            </button>
                            <a id="btn-open-gmaps" href="#" target="_blank" rel="noopener noreferrer" class="px-3 py-1 rounded-full bg-white/10 hover:bg-white/20 text-white text-[11px] font-semibold transition-colors flex items-center gap-1">
                                <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> Google Maps
                            </a>
                            <a id="btn-open-osm" href="#" target="_blank" rel="noopener noreferrer" class="px-3 py-1 rounded-full bg-white/10 hover:bg-white/20 text-white text-[11px] font-semibold transition-colors flex items-center gap-1">
                                <i class="fa-solid fa-map" aria-hidden="true"></i> OpenStreetMap
                            </a>
                            <button type="button" onclick="clearNavigationRoute()" class="px-3 py-1 rounded-full bg-white/10 hover:bg-rose-600 text-white text-[11px] font-semibold transition-colors">
                                <i class="fa-solid fa-xmark mr-1" aria-hidden="true"></i>Tutup Rute
                            </button>
                        </div>
                    </div>

                    <!-- Turn-by-Turn Expandable Steps Drawer -->
                    <div id="route-steps-drawer" class="hidden max-h-56 overflow-y-auto px-4 py-3 bg-navy-950 text-gray-200 text-xs border-b border-gray-800 space-y-2 custom-scrollbar">
                        <div class="flex items-center justify-between pb-2 border-b border-gray-800 font-semibold text-white text-xs">
                            <span class="flex items-center gap-2">
                                <i class="fa-solid fa-route text-emerald-400" aria-hidden="true"></i>
                                <span>Petunjuk Belokan Navigasi</span>
                            </span>
                            <span id="route-steps-count" class="text-[11px] text-gray-400">0 Belokan</span>
                        </div>
                        <div id="route-steps-list" class="space-y-1.5 text-[11px]"></div>
                    </div>

                    <!-- Map Container -->
                    <div id="search-map"></div>
                </div>

                <!-- LANDMARK INFO BANNER (IF FILTERED) -->
                @if(!empty($landmarkInfo))
                    <div class="rounded-2xl p-5 bg-white dark:bg-gray-900 border border-emerald-200 dark:border-emerald-800/70 shadow-sm flex flex-col sm:flex-row items-center justify-between gap-4">
                        <div class="flex items-center gap-3.5">
                            <div class="w-12 h-12 rounded-full bg-emerald-700 text-white flex items-center justify-center text-lg shadow-sm shrink-0">
                                <i class="fa-solid fa-landmark" aria-hidden="true"></i>
                            </div>
                            <div>
                                <span class="text-[11px] font-semibold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/70 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">Landmark Acuan Terpilih</span>
                                <h3 class="font-serif text-xl text-navy-900 dark:text-white mt-1">Hotel di Sekitar {{ $landmarkInfo['name'] }}</h3>
                                <p class="text-xs text-gray-600 dark:text-gray-400">Peta interaktif menampilkan pin emas lokasi {{ $landmarkInfo['name'] }} beserta hotel terdekat.</p>
                            </div>
                        </div>
                        <a href="{{ url('/search') }}" class="text-xs font-semibold text-navy-900 dark:text-gray-200 hover:border-emerald-500 px-4 py-2 rounded-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 transition-colors shrink-0 inline-flex items-center gap-1.5">
                            <i class="fa-solid fa-rotate-left text-[10px]" aria-hidden="true"></i> Reset Landmark
                        </a>
                    </div>
                @endif

                <!-- HOTEL CARDS GRID -->
                <div>
                    <!-- Grid Header -->
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center gap-2">
                            <span class="h-px w-5 bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>
                            <h2 class="font-serif text-lg text-navy-900 dark:text-white tracking-tight">Daftar Hotel di Medan</h2>
                        </div>
                        <div class="text-xs text-gray-600 dark:text-gray-400">
                            Menampilkan <span class="font-semibold text-navy-900 dark:text-white">{{ count($hotels ?? []) }}</span> hotel
                        </div>
                    </div>

                    <!-- SKELETON LOADING GRID (DISPLAYED ON FILTER/SORT/NAV) -->
                    <div id="skeleton-grid" role="status" aria-live="polite" aria-label="Memuat hasil pencarian hotel" class="hidden grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5 mb-5">
                        @for($i = 0; $i < 6; $i++)
                            <x-skeleton-card />
                        @endfor
                    </div>

                    @if(($explainMode ?? false) && !empty($hotels))
                        <section aria-label="Rincian skor peringkat" class="mb-5 p-4 rounded-2xl bg-slate-900 text-slate-100 border border-slate-700 text-xs font-mono overflow-x-auto">
                            <div class="font-semibold text-emerald-300 mb-2">Mode Penjelasan Peringkat (?explain=1)</div>
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="border-b border-slate-700 text-slate-400">
                                        <th class="py-1 pr-3">Hotel</th>
                                        <th class="py-1 pr-3">Total</th>
                                        <th class="py-1 pr-3">Exact</th>
                                        <th class="py-1 pr-3">Prefix</th>
                                        <th class="py-1 pr-3">Fuzzy</th>
                                        <th class="py-1 pr-3">Entity</th>
                                        <th class="py-1 pr-3">Rating</th>
                                        <th class="py-1">DistInv</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach(array_slice($hotels, 0, 10) as $expHotel)
                                        @php $ex = $expHotel['rank_explain'] ?? []; @endphp
                                        <tr class="border-b border-slate-800/70">
                                            <td class="py-1 pr-3 font-sans font-medium text-white">{{ $expHotel['nama'] }}</td>
                                            <td class="py-1 pr-3 text-emerald-300 font-bold">{{ $ex['total'] ?? 0 }}</td>
                                            <td class="py-1 pr-3">{{ $ex['exact'] ?? 0 }}</td>
                                            <td class="py-1 pr-3">{{ $ex['prefix'] ?? 0 }}</td>
                                            <td class="py-1 pr-3">{{ $ex['fuzzy'] ?? 0 }}</td>
                                            <td class="py-1 pr-3">{{ $ex['entity_match'] ?? 0 }}</td>
                                            <td class="py-1 pr-3">{{ $ex['rating_normal'] ?? 0 }}</td>
                                            <td class="py-1">{{ $ex['distance_inverse'] ?? 0 }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </section>
                    @endif

                    <!-- Results Grid -->
                    <div id="hotel-results-grid" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
                        @forelse ($hotels ?? [] as $item)
                            @php
                                $pageIndex = (int)ceil($loop->iteration / 20);
                            @endphp
                            <x-card-hotel :hotel="$item"
                                          :landmarks="$landmarks ?? []"
                                          :page-index="$pageIndex"
                                          :selected-landmark="$selectedLandmark ?? ''"
                                          :search-query="$q ?? ''" />
                        @empty
                            <!-- EMPTY STATE -->
                            <div class="col-span-full">
                                <div class="rounded-2xl p-12 text-center bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 shadow-sm">
                                    <!-- Illustration SVG -->
                                    <div class="w-24 h-24 mx-auto mb-5 rounded-full bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 flex items-center justify-center text-emerald-700 dark:text-emerald-400">
                                        <i class="fa-solid fa-magnifying-glass text-3xl" aria-hidden="true"></i>
                                    </div>

                                    <h3 class="font-serif text-2xl text-navy-900 dark:text-white mb-2">Hotel Tidak Ditemukan</h3>
                                    <p class="text-gray-600 dark:text-gray-400 text-sm mb-5 max-w-md mx-auto">
                                        Tidak ada hotel yang cocok dengan filter pencarian Anda di Medan. Coba ubah kata kunci, pilih saran di bawah, atau hapus beberapa filter.
                                    </p>

                                    @if(!empty($emptySuggestions))
                                        <div class="mb-6">
                                            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">Mungkin maksud Anda:</p>
                                            <div class="flex flex-wrap items-center justify-center gap-2">
                                                @foreach($emptySuggestions as $sug)
                                                    <a href="{{ route('search', ['q' => $sug['label']]) }}"
                                                       class="px-3.5 py-1.5 rounded-full text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 hover:bg-emerald-100 dark:hover:bg-emerald-900/60 transition-colors">
                                                        {{ $sug['label'] }}
                                                    </a>
                                                @endforeach
                                            </div>
                                        </div>
                                    @else
                                        <div class="mb-6">
                                            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">Saran pencarian populer:</p>
                                            <div class="flex flex-wrap items-center justify-center gap-2">
                                                @foreach(['Istana Maimun', 'Sun Plaza', 'Merdeka Walk', 'Grand Sakura Hotel', 'Kolam Renang'] as $pop)
                                                    <a href="{{ route('search', ['q' => $pop]) }}"
                                                       class="px-3.5 py-1.5 rounded-full text-xs font-semibold bg-gray-100 dark:bg-gray-800 text-navy-900 dark:text-gray-200 hover:bg-emerald-50 dark:hover:bg-emerald-950/50 hover:text-emerald-700 dark:hover:text-emerald-300 transition-colors">
                                                        {{ $pop }}
                                                    </a>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    <div class="flex flex-col sm:flex-row items-center justify-center gap-3">
                                        <a href="{{ route('search') }}"
                                           class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-6 py-2.5 rounded-full shadow-sm flex items-center gap-2 transition-colors">
                                            <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                                            <span>Reset Semua Filter</span>
                                        </a>
                                        <a href="{{ url('/') }}"
                                           class="border border-gray-200 dark:border-gray-700 text-navy-900 dark:text-gray-200 font-semibold px-6 py-2.5 rounded-full hover:border-emerald-500 hover:text-emerald-700 dark:hover:text-emerald-300 transition-colors flex items-center gap-2">
                                            <i class="fa-solid fa-house" aria-hidden="true"></i>
                                            <span>Kembali ke Beranda</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endforelse
                    </div>

                    <!-- Client-Side Slide Pagination Controls (20 Hotels per Slide) -->
                    @php
                        $totalHotels = count($hotels ?? []);
                        $totalPages = (int)ceil($totalHotels / 20);
                    @endphp
                    @if($totalPages > 1)
                        <div id="hotel-pagination-container" class="mt-8 pt-6 border-t border-gray-200 dark:border-gray-800 flex flex-col sm:flex-row items-center justify-between gap-4">
                            <p class="text-xs text-gray-600 dark:text-gray-400 font-medium">
                                Menampilkan <span id="pagination-range-text" class="font-bold text-navy-900 dark:text-white">1 - {{ min(20, $totalHotels) }}</span> dari <span class="font-bold text-emerald-700 dark:text-emerald-400">{{ $totalHotels }}</span> hotel
                            </p>
                            <div class="flex items-center gap-1.5 flex-wrap justify-center" id="pagination-buttons-bar">
                                <button type="button" onclick="changeHotelPage(currentHotelPage - 1)" id="btn-page-prev" class="px-3.5 py-1.5 rounded-full border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-xs font-semibold text-navy-900 dark:text-gray-200 hover:border-emerald-500 disabled:opacity-40 disabled:cursor-not-allowed transition-colors motion-reduce:transition-none" disabled>
                                    <i class="fa-solid fa-chevron-left text-[10px] mr-1" aria-hidden="true"></i> Sebelumnya
                                </button>
                                @for($p = 1; $p <= $totalPages; $p++)
                                    <button type="button" onclick="changeHotelPage({{ $p }})" class="page-num-btn w-8 h-8 rounded-full text-xs font-semibold transition-colors motion-reduce:transition-none flex items-center justify-center {{ $p === 1 ? 'bg-emerald-700 text-white shadow-sm' : 'border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-navy-900 dark:text-gray-200 hover:border-emerald-500' }}" data-page-btn="{{ $p }}">
                                        {{ $p }}
                                    </button>
                                @endfor
                                <button type="button" onclick="changeHotelPage(currentHotelPage + 1)" id="btn-page-next" class="px-3.5 py-1.5 rounded-full border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-xs font-semibold text-navy-900 dark:text-gray-200 hover:border-emerald-500 disabled:opacity-40 disabled:cursor-not-allowed transition-colors motion-reduce:transition-none">
                                    Selanjutnya <i class="fa-solid fa-chevron-right text-[10px] ml-1" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Floating Mobile Quick Actions Bar -->
        <div class="lg:hidden fixed bottom-20 inset-x-0 z-30 flex justify-center pointer-events-none px-4">
            <div class="pointer-events-auto bg-navy-900/95 dark:bg-gray-900/95 backdrop-blur-md text-white rounded-full p-1.5 shadow-2xl border border-white/20 flex items-center gap-1">
                <button type="button" onclick="toggleMobileFilter()" class="px-4 py-2 rounded-full text-xs font-semibold hover:bg-white/10 transition-colors flex items-center gap-1.5">
                    <i class="fa-solid fa-sliders text-emerald-400" aria-hidden="true"></i>
                    <span>Filter</span>
                </button>
                <div class="h-4 w-px bg-white/20" aria-hidden="true"></div>
                <button type="button" onclick="toggleMap()" class="px-4 py-2 rounded-full text-xs font-semibold hover:bg-white/10 transition-colors flex items-center gap-1.5">
                    <i class="fa-solid fa-map-location-dot text-emerald-400" aria-hidden="true"></i>
                    <span id="mobile-map-toggle-label">Peta</span>
                </button>
                <div class="h-4 w-px bg-white/20" aria-hidden="true"></div>
                <button type="button" onclick="window.scrollTo({top: 0, behavior: 'smooth'})" class="w-8 h-8 rounded-full flex items-center justify-center text-xs hover:bg-white/10 transition-colors" aria-label="Kembali ke atas">
                    <i class="fa-solid fa-arrow-up" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </main>

    <!-- ============================================================
         FOOTER
    ============================================================ -->
    <x-footer />

    <!-- ============================================================
         GOOGLE MAPS JAVASCRIPT API & LIVE NAVIGATION
    ============================================================ -->
    <script>
        // Hotel data from PHP
        const hotelData = @json($hotels ?? []);

        let map = null;
        let markers = [];
        let infoWindows = [];
        let activeInfoWindow = null;
        let mapVisible = true;
        let directionsService = null;
        let directionsRenderer = null;
        let currentUserCoords = @json(($userLat && $userLng) ? ['lat' => $userLat, 'lng' => $userLng] : null);

        // Custom map styles
        const mapStyles = [
            { featureType: "water",        elementType: "geometry",   stylers: [{ color: "#bfdbfe" }] },
            { featureType: "landscape",     elementType: "geometry",   stylers: [{ color: "#f8fafc" }] },
            { featureType: "road.highway",  elementType: "geometry",   stylers: [{ color: "#93c5fd" }, { lightness: 10 }] },
            { featureType: "road.arterial", elementType: "geometry",   stylers: [{ color: "#bfdbfe" }] },
            { featureType: "road.local",    elementType: "geometry",   stylers: [{ color: "#e2e8f0" }] },
            { featureType: "poi",           elementType: "geometry",   stylers: [{ color: "#dbeafe" }] },
            { featureType: "poi.park",      elementType: "geometry",   stylers: [{ color: "#bbf7d0" }] },
            { featureType: "transit",       elementType: "geometry",   stylers: [{ color: "#e0e7ff" }] },
            { elementType: "labels.text.stroke", stylers: [{ color: "#f8fafc" }] },
            { elementType: "labels.text.fill",   stylers: [{ color: "#475569" }] },
            { featureType: "administrative.locality", elementType: "labels.text.fill", stylers: [{ color: "#1e40af" }] },
            { featureType: "poi",                     elementType: "labels.text.fill", stylers: [{ color: "#64748b" }] },
            { featureType: "road",                    elementType: "labels.text.fill", stylers: [{ color: "#64748b" }] },
        ];

        function initMap() {
            map = new google.maps.Map(document.getElementById('search-map'), {
                center: { lat: 3.5952, lng: 98.6722 },
                zoom: 13,
                styles: mapStyles,
                mapTypeControl: false,
                streetViewControl: true,
                fullscreenControl: true,
                zoomControl: true,
                gestureHandling: 'cooperative',
                clickableIcons: false,
            });

            directionsService = new google.maps.DirectionsService();
            directionsRenderer = new google.maps.DirectionsRenderer({
                map: map,
                suppressMarkers: false,
                polylineOptions: {
                    strokeColor: '#4f46e5',
                    strokeWeight: 5,
                    strokeOpacity: 0.85
                }
            });

            // Add markers for hotels with coordinates
            hotelData.forEach((hotel, idx) => {
                const lat = parseFloat(hotel.latitude);
                const lng = parseFloat(hotel.longitude);
                if (!lat || !lng || isNaN(lat) || isNaN(lng)) return;

                const markerSvg = `
                    <svg xmlns="http://www.w3.org/2000/svg" width="38" height="50" viewBox="0 0 38 50">
                        <defs>
                            <linearGradient id="mg${idx}" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" style="stop-color:#2563eb"/>
                                <stop offset="100%" style="stop-color:#4f46e5"/>
                            </linearGradient>
                            <filter id="shadow${idx}" x="-20%" y="-20%" width="140%" height="140%">
                                <feDropShadow dx="0" dy="2" stdDeviation="2" flood-color="rgba(37,99,235,0.4)"/>
                            </filter>
                        </defs>
                        <path d="M19 2C10.7 2 4 8.7 4 17c0 11.3 15 29 15 29s15-17.7 15-29c0-8.3-6.7-15-15-15z"
                              fill="url(#mg${idx})" filter="url(#shadow${idx})"/>
                        <circle cx="19" cy="17" r="8" fill="white" opacity="0.95"/>
                        <text x="19" y="21" text-anchor="middle" font-size="10" fill="#2563eb" font-weight="bold" font-family="Inter,sans-serif">ðŸ¨</text>
                    </svg>`;

                const marker = new google.maps.Marker({
                    position: { lat: lat, lng: lng },
                    map: map,
                    title: hotel.nama ?? 'Hotel',
                    icon: {
                        url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(markerSvg),
                        scaledSize: new google.maps.Size(38, 50),
                        anchor: new google.maps.Point(19, 50),
                    },
                    animation: google.maps.Animation.DROP,
                });

                const stars = parseInt(hotel.bintang ?? hotel.starRating ?? 0);
                const starStr = 'â˜…'.repeat(Math.min(stars, 5));
                const price = parseInt(hotel.harga ?? hotel.startPrice ?? 0);
                const priceStr = price > 0 ? 'Rp ' + price.toLocaleString('id-ID') : 'Hubungi kami';
                const safeName = (hotel.nama ?? 'Hotel').replace(/'/g, "\\'");

                const infoContent = `
                    <div style="font-family:Inter,sans-serif; min-width:220px; max-width:260px; padding:4px 0;">
                        <div style="font-size:13px; font-weight:800; color:#1e3a8a; margin-bottom:4px; line-height:1.3;">
                            ${hotel.nama ?? 'Hotel'}
                        </div>
                        ${stars > 0 ? `<div style="color:#f59e0b; font-size:12px; margin-bottom:4px;">${starStr}</div>` : ''}
                        <div style="font-size:11px; color:#64748b; margin-bottom:6px; display:flex; align-items:flex-start; gap:4px;">
                            <span style="color:#3b82f6;">ðŸ“</span>
                            ${hotel.alamat ?? 'Medan, Sumatera Utara'}
                        </div>
                        <div style="display:flex; align-items:center; justify-content:space-between; margin-top:8px; padding-top:8px; border-top:1px solid #e2e8f0;">
                            <span style="font-size:13px; font-weight:900; color:#2563eb;">${priceStr}</span>
                            <div style="display:flex; gap:4px;">
                                <button type="button" onclick="startNavigationToHotel(${lat}, ${lng}, '${safeName}')"
                                        style="background:#059669; color:white; font-size:10px; font-weight:700; padding:4px 8px; border-radius:8px; border:none; cursor:pointer;">
                                    ðŸ§­ Rute
                                </button>
                                <a href="/hotel/${hotel.id ?? ''}" style="background:linear-gradient(135deg,#2563eb,#4f46e5); color:white; font-size:10px; font-weight:700; padding:4px 10px; border-radius:8px; text-decoration:none;">Detail â†’</a>
                            </div>
                        </div>
                    </div>`;

                const infoWindow = new google.maps.InfoWindow({
                    content: infoContent,
                    pixelOffset: new google.maps.Size(0, -10),
                });

                marker.addListener('click', () => {
                    if (activeInfoWindow) activeInfoWindow.close();
                    infoWindow.open({ anchor: marker, map });
                    activeInfoWindow = infoWindow;
                    highlightCard(hotel.id ?? idx);
                });

                markers.push({ marker, hotelId: hotel.id ?? idx, lat, lng });
                infoWindows.push(infoWindow);
            });

            if (markers.length > 0) {
                const bounds = new google.maps.LatLngBounds();
                markers.forEach(m => bounds.extend(m.marker.getPosition()));
                if (markers.length === 1) {
                    map.setCenter(markers[0].marker.getPosition());
                    map.setZoom(15);
                } else {
                    map.fitBounds(bounds, { top: 40, right: 40, bottom: 40, left: 40 });
                }
            }

            // Place Landmark Pin & Center Map on Landmark if landmark is selected
            const landmarkInfo = @json($landmarkInfo ?? null);
            if (landmarkInfo && landmarkInfo.lat && landmarkInfo.lon) {
                const lmMarkerSvg = `
                    <svg xmlns="http://www.w3.org/2000/svg" width="46" height="58" viewBox="0 0 44 56">
                        <defs>
                            <linearGradient id="lmGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" style="stop-color:#f59e0b"/>
                                <stop offset="100%" style="stop-color:#b45309"/>
                            </linearGradient>
                            <filter id="lmShadow" x="-20%" y="-20%" width="140%" height="140%">
                                <feDropShadow dx="0" dy="3" stdDeviation="3" flood-color="rgba(180,83,9,0.5)"/>
                            </filter>
                        </defs>
                        <path d="M22 2C12.06 2 4 10.06 4 20c0 13.5 18 34 18 34s18-20.5 18-34c0-9.94-8.06-18-18-18z"
                              fill="url(#lmGrad)" filter="url(#lmShadow)" stroke="#ffffff" stroke-width="2"/>
                        <circle cx="22" cy="20" r="9" fill="white"/>
                        <text x="22" y="24" text-anchor="middle" font-size="11">ðŸ›ï¸</text>
                    </svg>`;

                const lmPos = { lat: parseFloat(landmarkInfo.lat), lng: parseFloat(landmarkInfo.lon) };
                const lmMarker = new google.maps.Marker({
                    position: lmPos,
                    map: map,
                    title: landmarkInfo.name + ' (Pusat Landmark)',
                    icon: {
                        url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(lmMarkerSvg),
                        scaledSize: new google.maps.Size(46, 58),
                        anchor: new google.maps.Point(23, 58),
                    },
                    zIndex: 9999,
                    animation: google.maps.Animation.DROP
                });

                const lmInfoWindow = new google.maps.InfoWindow({
                    content: `
                        <div style="font-family:Inter,sans-serif;padding:6px;min-width:190px;">
                            <span style="font-size:10px;font-weight:800;color:#b45309;text-transform:uppercase;background:#fef3c7;padding:2px 6px;border-radius:4px;">ðŸ›ï¸ Landmark Pencarian</span>
                            <div style="font-size:13px;font-weight:800;color:#0f172a;margin-top:4px;">${landmarkInfo.name}</div>
                            <div style="font-size:11px;color:#64748b;margin-top:2px;">Pusat koordinat pencarian hotel sekitar</div>
                        </div>`,
                });
                lmMarker.addListener('click', () => {
                    if (activeInfoWindow) activeInfoWindow.close();
                    lmInfoWindow.open({ anchor: lmMarker, map });
                    activeInfoWindow = lmInfoWindow;
                });

                // Follow & Center Map on the requested landmark
                map.setCenter(lmPos);
                map.setZoom(15);
                setTimeout(() => {
                    lmInfoWindow.open({ anchor: lmMarker, map });
                    activeInfoWindow = lmInfoWindow;
                }, 600);
            }
        }

        const ALL_LANDMARKS = @json($landmarks ?? []);
        function focusLandmarkDropdown(name) {
            if (!name || !map) return;
            const target = ALL_LANDMARKS.find(lm => (lm.nama || '').toLowerCase() === name.toLowerCase());
            if (target && target.lat && target.lon) {
                const pos = { lat: parseFloat(target.lat), lng: parseFloat(target.lon) };
                map.panTo(pos);
                map.setZoom(15);
            }
        }

        let routeStepsVisible = false;
        function toggleRouteSteps() {
            const drawer = document.getElementById('route-steps-drawer');
            const label = document.getElementById('btn-steps-label');
            if (!drawer) return;
            routeStepsVisible = !routeStepsVisible;
            if (routeStepsVisible) {
                drawer.classList.remove('hidden');
                if (label) label.innerText = 'Tutup Belokan';
            } else {
                drawer.classList.add('hidden');
                if (label) label.innerText = 'Petunjuk Belokan';
            }
        }

        // Dual-Engine Live Route Navigation to Selected Hotel
        async function startNavigationToHotel(destLat, destLng, destName) {
            if (!map) return;

            // Make map visible if hidden
            if (!mapVisible) toggleMap();
            document.getElementById('map-section')?.scrollIntoView({ behavior: 'smooth', block: 'center' });

            const origin = currentUserCoords || { lat: 3.5928, lng: 98.6748 }; // Default Stasiun Medan KM 0
            const destination = { lat: parseFloat(destLat), lng: parseFloat(destLng) };

            // Attempt Google Directions first
            if (directionsService && directionsRenderer) {
                directionsService.route(
                    {
                        origin: origin,
                        destination: destination,
                        travelMode: google.maps.TravelMode.DRIVING
                    },
                    function(result, status) {
                        if (status === google.maps.DirectionsStatus.OK) {
                            if (window.activePolyline) {
                                window.activePolyline.setMap(null);
                                window.activePolyline = null;
                            }
                            if (window.navOriginMarker) { window.navOriginMarker.setMap(null); window.navOriginMarker = null; }
                            if (window.navDestMarker) { window.navDestMarker.setMap(null); window.navDestMarker = null; }
                            directionsRenderer.setDirections(result);

                            const route = result.routes[0].legs[0];
                            const steps = (route.steps || []).map(st => ({
                                instruction: (st.instructions || '').replace(/<[^>]+>/g, ' '),
                                distance: st.distance ? st.distance.text : ''
                            }));
                            updateNavigationUI(destName, route.distance.text, route.duration.text, 'Google Maps', steps, origin, destination);
                        } else {
                            console.warn('Google Directions failed (' + status + '), switching to OpenStreetMap OSRM...');
                            routeWithOSRM(origin, destination, destName);
                        }
                    }
                );
            } else {
                routeWithOSRM(origin, destination, destName);
            }
        }

        async function routeWithOSRM(origin, destination, destName) {
            try {
                const url = `https://router.project-osrm.org/route/v1/driving/${origin.lng},${origin.lat};${destination.lng},${destination.lat}?overview=full&geometries=geojson&steps=true`;
                const res = await fetch(url);
                if (!res.ok) throw new Error('OSRM network error');
                const data = await res.json();
                if (data.code === 'Ok' && data.routes && data.routes.length > 0) {
                    const route = data.routes[0];
                    const coords = route.geometry.coordinates.map(c => ({ lat: c[1], lng: c[0] }));
                    const km = (route.distance / 1000).toFixed(1) + ' km';
                    const mins = Math.max(1, Math.round(route.duration / 60)) + ' mnt';
                    const steps = (route.legs[0]?.steps || []).map(st => {
                        let inst = st.maneuver.type;
                        if (st.maneuver.modifier) inst += ' ' + st.maneuver.modifier;
                        if (st.name) inst += ' ke ' + st.name;
                        return {
                            instruction: inst.charAt(0).toUpperCase() + inst.slice(1),
                            distance: st.distance < 1000 ? Math.round(st.distance) + ' m' : (st.distance/1000).toFixed(1) + ' km'
                        };
                    });
                    renderPolylineOnMap(coords, destName);
                    updateNavigationUI(destName, km, mins, 'OpenStreetMap (OSRM)', steps, origin, destination);
                    return;
                }
            } catch (e) {
                console.warn('OSRM route fetch failed, falling back to geodesic path', e);
            }

            // Fallback direct smooth route
            const distKm = calcDistanceKm(origin.lat, origin.lng, destination.lat, destination.lng);
            const kmStr = distKm.toFixed(1) + ' km';
            const minsStr = Math.max(1, Math.round((distKm / 35) * 60)) + ' mnt';
            const steps = [
                { instruction: `Mulai dari posisi awal menuju arah ${destName}`, distance: '0 m' },
                { instruction: `Ikuti rute panduan jalan utama sepanjang ${(distKm * 0.8).toFixed(1)} km`, distance: `${(distKm * 0.8).toFixed(1)} km` },
                { instruction: `Tiba di tujuan: ${destName}`, distance: `${distKm.toFixed(1)} km` }
            ];
            renderPolylineOnMap([origin, destination], destName);
            updateNavigationUI(destName, kmStr, minsStr, 'Navigasi Langsung', steps, origin, destination);
        }

        function renderPolylineOnMap(coords, destName) {
            if (directionsRenderer) {
                try {
                    directionsRenderer.set('directions', null);
                } catch(e) {
                    try { directionsRenderer.setDirections(null); } catch(e2){}
                }
            }
            if (window.activePolyline) window.activePolyline.setMap(null);

            window.activePolyline = new google.maps.Polyline({
                path: coords,
                strokeColor: '#2563eb',
                strokeWeight: 5,
                strokeOpacity: 0.9,
                map: map
            });

            if (coords && coords.length > 0) {
                const originPt = coords[0];
                const destPt = coords[coords.length - 1];

                if (!window.navOriginMarker) {
                    window.navOriginMarker = new google.maps.Marker({
                        position: originPt,
                        map: map,
                        title: 'Titik Awal Navigasi',
                        zIndex: 9999,
                        icon: {
                            path: google.maps.SymbolPath.CIRCLE,
                            scale: 7,
                            fillColor: '#10b981',
                            fillOpacity: 1,
                            strokeColor: '#ffffff',
                            strokeWeight: 2.5
                        }
                    });
                } else {
                    window.navOriginMarker.setPosition(originPt);
                    window.navOriginMarker.setMap(map);
                }

                if (!window.navDestMarker) {
                    window.navDestMarker = new google.maps.Marker({
                        position: destPt,
                        map: map,
                        title: 'Tujuan: ' + (destName || 'Hotel'),
                        zIndex: 9999,
                        icon: {
                            path: google.maps.SymbolPath.BACKWARD_CLOSED_ARROW,
                            scale: 5,
                            fillColor: '#ef4444',
                            fillOpacity: 1,
                            strokeColor: '#ffffff',
                            strokeWeight: 2
                        }
                    });
                } else {
                    window.navDestMarker.setPosition(destPt);
                    window.navDestMarker.setMap(map);
                }
            }

            const bounds = new google.maps.LatLngBounds();
            coords.forEach(pt => bounds.extend(pt));
            map.fitBounds(bounds, { top: 40, right: 40, bottom: 40, left: 40 });
        }

        function updateNavigationUI(destName, distText, durText, engineName, steps, origin, destination) {
            const routeBar = document.getElementById('map-route-bar');
            const destTextEl = document.getElementById('map-route-destination');
            const statsText = document.getElementById('map-route-stats');
            const engineBadge = document.getElementById('map-route-engine-badge');
            const gmapsBtn = document.getElementById('btn-open-gmaps');
            const osmBtn = document.getElementById('btn-open-osm');

            if (routeBar) routeBar.classList.remove('hidden');
            if (destTextEl) destTextEl.innerText = destName;
            if (statsText) statsText.innerText = `${distText} Â· ${durText}`;
            if (engineBadge) engineBadge.innerText = engineName;

            if (gmapsBtn) {
                gmapsBtn.href = `https://www.google.com/maps/dir/?api=1&origin=${origin.lat},${origin.lng}&destination=${destination.lat},${destination.lng}&travelmode=driving`;
            }
            if (osmBtn) {
                osmBtn.href = `https://www.openstreetmap.org/directions?engine=fossgis_osrm_car&route=${origin.lat}%2C${origin.lng}%3B${destination.lat}%2C${destination.lng}`;
            }

            const stepsList = document.getElementById('route-steps-list');
            const stepsCount = document.getElementById('route-steps-count');
            if (stepsList) {
                if (stepsCount) stepsCount.innerText = `${steps.length} Belokan`;
                stepsList.innerHTML = steps.map((st, i) => `
                    <div class="p-2 rounded-xl bg-gray-800/80 border border-gray-700/60 flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-emerald-500/20 text-emerald-400 font-bold text-[10px] flex items-center justify-center shrink-0 border border-emerald-500/30">
                            ${i + 1}
                        </span>
                        <div class="flex-1 min-w-0">
                            <div class="text-white font-medium">${st.instruction}</div>
                            ${st.distance ? `<div class="text-[10px] text-gray-400 mt-0.5">${st.distance}</div>` : ''}
                        </div>
                    </div>
                `).join('');
            }
        }

        function clearNavigationRoute() {
            if (window.activePolyline) {
                window.activePolyline.setMap(null);
                window.activePolyline = null;
            }
            if (window.navOriginMarker) {
                window.navOriginMarker.setMap(null);
                window.navOriginMarker = null;
            }
            if (window.navDestMarker) {
                window.navDestMarker.setMap(null);
                window.navDestMarker = null;
            }
            if (directionsRenderer) {
                try {
                    directionsRenderer.set('directions', null);
                } catch(e) {
                    try { directionsRenderer.setDirections(null); } catch(e2){}
                }
            }
            const routeBar = document.getElementById('map-route-bar');
            const drawer = document.getElementById('route-steps-drawer');
            if (routeBar) routeBar.classList.add('hidden');
            if (drawer) drawer.classList.add('hidden');
            routeStepsVisible = false;
            const label = document.getElementById('btn-steps-label');
            if (label) label.innerText = 'Petunjuk Belokan';
        }

        // Detect user live location & calculate distances to all hotel cards
        function detectUserLocation() {
            const btn = document.getElementById('btn-detect-loc');
            if (btn) btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Mendeteksi...';

            if (!navigator.geolocation) {
                alert('Browser Anda tidak mendukung Geolocation.');
                if (btn) btn.innerHTML = '<i class="fa-solid fa-location-crosshairs"></i> Lokasi Saya';
                return;
            }

            navigator.geolocation.getCurrentPosition(
                function(pos) {
                    const uLat = pos.coords.latitude;
                    const uLng = pos.coords.longitude;
                    currentUserCoords = { lat: uLat, lng: uLng };

                    if (btn) btn.innerHTML = '<i class="fa-solid fa-check text-emerald-400"></i> Lokasi Aktif';

                    // Update hidden inputs for future filters
                    const inLat = document.getElementById('filter-user-lat');
                    const inLng = document.getElementById('filter-user-lng');
                    if (inLat) inLat.value = uLat;
                    if (inLng) inLng.value = uLng;

                    const userMarkerSvg = `
                        <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 36 36">
                            <circle cx="18" cy="18" r="14" fill="#3b82f6" fill-opacity="0.25"/>
                            <circle cx="18" cy="18" r="8" fill="#2563eb" stroke="#ffffff" stroke-width="2.5"/>
                        </svg>`;

                    new google.maps.Marker({
                        position: { lat: uLat, lng: uLng },
                        map: map,
                        title: 'Posisi Anda Saat Ini',
                        icon: {
                            url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(userMarkerSvg),
                            scaledSize: new google.maps.Size(36, 36),
                            anchor: new google.maps.Point(18, 18),
                        },
                        zIndex: 10000
                    });

                    map.panTo({ lat: uLat, lng: uLng });
                    map.setZoom(14);

                    // Compute distance to each hotel card and dynamically reorder
                    const grid = document.getElementById('hotel-results-grid');
                    const cards = Array.from(document.querySelectorAll('.hotel-card'));

                    cards.forEach(card => {
                        const hLat = parseFloat(card.dataset.lat);
                        const hLng = parseFloat(card.dataset.lng);
                        if (hLat && hLng) {
                            const d = calcDistanceKm(uLat, uLng, hLat, hLng);
                            card.dataset.distKm = d;
                            const badge = card.querySelector('.dist-badge');
                            if (badge) {
                                const distStr = d < 1 ? Math.round(d * 1000) + ' m' : d.toFixed(1) + ' km';
                                badge.innerHTML = `<i class="fa-solid fa-location-crosshairs text-[10px]"></i> ${distStr} dari posisi Anda`;
                                badge.classList.remove('hidden');
                            }
                        }
                    });

                    // Sort cards in DOM from closest to farthest
                    cards.sort((a, b) => {
                        const dA = parseFloat(a.dataset.distKm) || 999999;
                        const dB = parseFloat(b.dataset.distKm) || 999999;
                        return dA - dB;
                    });
                    cards.forEach((c, idx) => {
                        c.dataset.page = Math.ceil((idx + 1) / hotelsPerPage);
                        grid.appendChild(c);
                    });

                    // Hide prompt banner or update with success message
                    const promptBanner = document.getElementById('location-prompt-banner');
                    if (promptBanner) {
                        promptBanner.innerHTML = `
                            <div class="flex items-center gap-2.5 text-xs text-emerald-800 dark:text-emerald-300 font-semibold w-full">
                                <i class="fa-solid fa-circle-check text-emerald-500 text-base shrink-0"></i>
                                <span>Lokasi Aktif! Rekomendasi hotel telah diurutkan berdasarkan jarak terdekat dari posisi Anda saat ini.</span>
                            </div>`;
                        setTimeout(() => { promptBanner.style.display = 'none'; }, 4000);
                    }

                    changeHotelPage(1);
                },
                function(err) {
                    if (btn) btn.innerHTML = '<i class="fa-solid fa-location-crosshairs"></i> Lokasi Saya';
                },
                { enableHighAccuracy: true, timeout: 8000 }
            );
        }

        // Pagination State & Slide Navigation (20 Hotels per Page)
        let currentHotelPage = 1;
        const hotelsPerPage = 20;

        function changeHotelPage(pageNum) {
            const allCards = Array.from(document.querySelectorAll('.hotel-card'));
            const totalCards = allCards.length;
            const totalPages = Math.ceil(totalCards / hotelsPerPage) || 1;

            if (pageNum < 1) pageNum = 1;
            if (pageNum > totalPages) pageNum = totalPages;
            currentHotelPage = pageNum;

            allCards.forEach((card, idx) => {
                const cardPage = Math.ceil((idx + 1) / hotelsPerPage);
                card.dataset.page = cardPage;
                if (cardPage === currentHotelPage) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });

            // Update range text
            const rangeText = document.getElementById('pagination-range-text');
            if (rangeText) {
                const start = (currentHotelPage - 1) * hotelsPerPage + 1;
                const end = Math.min(currentHotelPage * hotelsPerPage, totalCards);
                rangeText.innerText = `${start} - ${end}`;
            }

            // Update buttons
            document.querySelectorAll('.page-num-btn').forEach(btn => {
                const p = parseInt(btn.dataset.pageBtn);
                if (p === currentHotelPage) {
                    btn.className = 'page-num-btn w-8 h-8 rounded-full text-xs font-semibold transition-colors motion-reduce:transition-none flex items-center justify-center bg-emerald-700 text-white shadow-sm';
                } else {
                    btn.className = 'page-num-btn w-8 h-8 rounded-full text-xs font-semibold transition-colors motion-reduce:transition-none flex items-center justify-center border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-navy-900 dark:text-gray-200 hover:border-emerald-500';
                }
            });

            const prevBtn = document.getElementById('btn-page-prev');
            const nextBtn = document.getElementById('btn-page-next');
            if (prevBtn) prevBtn.disabled = (currentHotelPage <= 1);
            if (nextBtn) nextBtn.disabled = (currentHotelPage >= totalPages);

            // Smooth scroll up to results grid if user clicked pagination
            const grid = document.getElementById('hotel-results-grid');
            if (grid && window.scrollY > grid.offsetTop) {
                grid.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        function toggleMobileFilter(forceClose = false) {
            const aside = document.getElementById('filter-aside');
            const backdrop = document.getElementById('filter-backdrop');
            if (!aside) return;

            const isCurrentlyOpen = !aside.classList.contains('translate-x-full');
            if (forceClose || isCurrentlyOpen) {
                aside.classList.add('translate-x-full');
                if (backdrop) backdrop.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            } else {
                aside.classList.remove('translate-x-full');
                if (backdrop) backdrop.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
            }
        }

        // Proactively ask for geolocation if not already set
        window.addEventListener('DOMContentLoaded', () => {
            const hasLat = document.getElementById('filter-user-lat')?.value;
            if (!hasLat && navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    function(pos) {
                        detectUserLocation();
                    },
                    function(err) {
                        // User dismissed/denied: prompt banner remains visible for them to click
                    },
                    { enableHighAccuracy: true, timeout: 6000 }
                );
            }
        });

        function calcDistanceKm(lat1, lon1, lat2, lon2) {
            const R = 6371;
            const dLat = (lat2 - lat1) * Math.PI / 180;
            const dLon = (lon2 - lon1) * Math.PI / 180;
            const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
                      Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                      Math.sin(dLon/2) * Math.sin(dLon/2);
            return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
        }

        function highlightCard(hotelId) {
            document.querySelectorAll('.hotel-card').forEach(card => {
                card.classList.remove('highlighted');
            });
            const card = document.getElementById('hotel-card-' + hotelId);
            if (card) {
                card.classList.add('highlighted');
                card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        }

        function focusHotelOnMap(hotelId, lat, lng) {
            if (!lat || !lng) return;
            if (!mapVisible) toggleMap();
            document.getElementById('map-section')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            if (!map) return;
            const target = markers.find(m => String(m.hotelId) === String(hotelId));
            if (target) {
                map.panTo({ lat: parseFloat(lat), lng: parseFloat(lng) });
                map.setZoom(16);
                if (activeInfoWindow) activeInfoWindow.close();
                google.maps.event.trigger(target.marker, 'click');
            }
            highlightCard(hotelId);
        }

        function toggleMap() {
            const section = document.getElementById('map-section');
            const label   = document.getElementById('map-toggle-label');
            const mobileLabel = document.getElementById('mobile-map-toggle-label');
            mapVisible = !mapVisible;
            if (mapVisible) {
                section.style.display = '';
                if (label) label.textContent = 'Sembunyikan Peta';
                if (mobileLabel) mobileLabel.textContent = 'Peta';
                if (map) {
                    setTimeout(() => {
                        google.maps.event.trigger(map, 'resize');
                    }, 80);
                }
            } else {
                section.style.display = 'none';
                if (label) label.textContent = 'Tampilkan Peta';
                if (mobileLabel) mobileLabel.textContent = 'Buka Peta';
            }
        }

        // Top Loader & Skeleton Triggers
        function triggerTopLoader() {
            const bar = document.getElementById('top-loader');
            if (bar) {
                bar.style.width = '40%';
                setTimeout(() => { bar.style.width = '80%'; }, 200);
            }
        }

        window.addEventListener('beforeunload', () => {
            triggerTopLoader();
        });

        document.getElementById('search-filter-form')?.addEventListener('submit', () => {
            triggerTopLoader();
            const skeleton = document.getElementById('skeleton-grid');
            const results = document.getElementById('hotel-results-grid');
            if (skeleton && results) {
                skeleton.classList.remove('hidden');
                results.classList.add('opacity-30');
            }
        });

        // Saved Filter Presets (localStorage)
        function renderSavedPresets() {
            const listEl = document.getElementById('saved-presets-list');
            if (!listEl) return;
            const presets = JSON.parse(localStorage.getItem('roomify_filter_presets') || '[]');
            if (presets.length === 0) {
                listEl.innerHTML = '<span class="text-[11px] text-gray-500 dark:text-gray-400 italic">Belum ada preset tersimpan.</span>';
                return;
            }
            listEl.innerHTML = presets.map((p, idx) => `
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-[11px]">
                    <a href="${p.url}" class="font-semibold hover:underline">${p.name}</a>
                    <button type="button" onclick="deletePreset(${idx})" aria-label="Hapus preset ${p.name}" class="text-gray-500 hover:text-rose-600 ml-0.5">&times;</button>
                </span>
            `).join('');
        }

        function saveCurrentFilterPreset() {
            const currentUrl = window.location.pathname + window.location.search;
            const params = new URLSearchParams(window.location.search);
            let label = [];
            if (params.get('landmark')) label.push(params.get('landmark'));
            if (params.get('rating')) label.push(params.get('rating') + '★');
            if (params.get('price_max')) label.push('<=' + (parseInt(params.get('price_max'))/1000) + 'k');
            if (params.get('with_price') === '1') label.push('Ada Harga');
            const name = label.length > 0 ? label.join(' · ') : 'Filter ' + new Date().toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'});

            const presets = JSON.parse(localStorage.getItem('roomify_filter_presets') || '[]');
            presets.unshift({ name, url: currentUrl });
            if (presets.length > 5) presets.pop();
            localStorage.setItem('roomify_filter_presets', JSON.stringify(presets));
            renderSavedPresets();
        }

        function deletePreset(idx) {
            const presets = JSON.parse(localStorage.getItem('roomify_filter_presets') || '[]');
            presets.splice(idx, 1);
            localStorage.setItem('roomify_filter_presets', JSON.stringify(presets));
            renderSavedPresets();
        }

        document.addEventListener('DOMContentLoaded', renderSavedPresets);
    </script>

    <!-- Load Google Maps JS API -->
    <script async defer
            src="https://maps.googleapis.com/maps/api/js?key={{ config('services.google_maps.key') }}&callback=initMap&libraries=places,geometry">
    </script>

    <!-- Compare Hotels Floating Bar & Modal -->
    <x-compare-bar />

    <!-- Roomify AI Chatbot Concierge Component -->
    <x-ai-chat-widget />

    @include('partials.roomify-polish')
</body>
</html>
