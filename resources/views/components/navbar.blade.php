@props(['active' => '', 'transparent' => false, 'overlay' => false])

@php
    $isTransparent = filter_var($transparent, FILTER_VALIDATE_BOOLEAN);
    $isOverlay = filter_var($overlay, FILTER_VALIDATE_BOOLEAN);
@endphp

<header
    x-data="{
        scrolled: false,
        mobileOpen: false,
        transparentMode: {{ $isTransparent ? 'true' : 'false' }},
        init() {
            this.scrolled = window.scrollY > 24;
        }
    }"
    @scroll.window.passive="scrolled = window.scrollY > 24"
    @keydown.escape.window="mobileOpen = false"
    :class="(transparentMode && !scrolled && !mobileOpen)
        ? 'bg-transparent border-transparent text-white shadow-none'
        : 'bg-white/95 dark:bg-gray-950/95 backdrop-blur-md border-gray-100 dark:border-gray-800 text-navy-900 dark:text-white ' + (scrolled ? 'shadow-md' : 'shadow-sm')"
    class="{{ $isOverlay ? 'fixed inset-x-0 top-0 z-50' : 'sticky top-0 z-40' }} border-b transition-colors duration-300 motion-reduce:transition-none {{ $isTransparent ? 'bg-transparent border-transparent text-white' : 'bg-white/95 dark:bg-gray-950/95 backdrop-blur-md border-gray-100 dark:border-gray-800 text-navy-900 dark:text-white shadow-sm' }}"
>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16 lg:h-20 gap-4">

            <!-- Brand Logo -->
            <a href="{{ route('home') }}"
               class="flex items-center gap-2.5 group shrink-0 rounded-full py-1 pr-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                <x-application-logo aria-hidden="true" class="w-9 h-9 drop-shadow-sm transition-transform duration-200 group-hover:scale-105 motion-reduce:transition-none motion-reduce:transform-none" />
                <div class="flex items-baseline gap-2">
                    <span
                        :class="(transparentMode && !scrolled && !mobileOpen) ? 'text-white' : 'text-navy-900 dark:text-white'"
                        class="font-serif text-2xl tracking-tight leading-none transition-colors duration-200 motion-reduce:transition-none {{ $isTransparent ? 'text-white' : 'text-navy-900 dark:text-white' }}">
                        Roomify<span class="italic text-emerald-500">.</span>
                    </span>
                    <span
                        :class="(transparentMode && !scrolled && !mobileOpen)
                            ? 'text-white/95 bg-white/15 border-white/25'
                            : 'text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/70 border-emerald-200/80 dark:border-emerald-800/70'"
                        class="hidden sm:inline-flex items-center text-[10px] font-semibold uppercase tracking-widest border px-2.5 py-0.5 rounded-full {{ $isTransparent ? 'text-white/95 bg-white/15 border-white/25' : 'text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/70 border-emerald-200/80 dark:border-emerald-800/70' }}">
                        Medan
                    </span>
                </div>
            </a>

            <!-- Primary Navigation Links -->
            <nav aria-label="Utama" class="hidden md:flex items-center gap-1">
                @php
                    $navItems = [
                        ['key' => 'home',      'label' => 'Beranda',      'href' => route('home'),           'icon' => 'fa-house'],
                        ['key' => 'search',    'label' => 'Cari Hotel',   'href' => route('search'),         'icon' => 'fa-magnifying-glass'],
                        ['key' => 'landmarks', 'label' => 'Landmark',     'href' => route('landmark.index'), 'icon' => 'fa-landmark'],
                        ['key' => 'semantik',  'label' => 'Web Semantik', 'href' => route('semantik.index'), 'icon' => 'fa-diagram-project'],
                    ];
                @endphp

                @foreach($navItems as $item)
                    @php $isActive = $active === $item['key']; @endphp
                    <a href="{{ $item['href'] }}"
                       @if($isActive) aria-current="page" @endif
                       :class="(transparentMode && !scrolled && !mobileOpen)
                           ? '{{ $isActive ? 'bg-white/20 text-white font-semibold underline decoration-emerald-400 decoration-2 underline-offset-4' : 'text-white/90 hover:text-white hover:bg-white/10' }}'
                           : '{{ $isActive ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-semibold underline decoration-emerald-600 decoration-2 underline-offset-4' : 'text-gray-700 dark:text-gray-200 hover:text-navy-900 dark:hover:text-white hover:bg-gray-100/80 dark:hover:bg-gray-800/70' }}'"
                       class="px-4 py-2 rounded-full text-sm font-medium transition-colors duration-150 motion-reduce:transition-none inline-flex items-center gap-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 {{ $isTransparent ? ($isActive ? 'bg-white/20 text-white font-semibold' : 'text-white/90 hover:text-white') : ($isActive ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-semibold underline decoration-emerald-600 decoration-2 underline-offset-4' : 'text-gray-700 dark:text-gray-200 hover:text-navy-900 dark:hover:text-white hover:bg-gray-100/80 dark:hover:bg-gray-800/70') }}">
                        <i class="fa-solid {{ $item['icon'] }} text-xs opacity-80" aria-hidden="true"></i>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <!-- Right Actions -->
            <div class="flex items-center gap-2.5 shrink-0">
                <!-- Theme Switcher Toggle -->
                <button type="button"
                        onclick="if (typeof cycleThemeMode === 'function') { cycleThemeMode(); } else if (typeof toggleTheme === 'function') { toggleTheme(); }"
                        :class="(transparentMode && !scrolled && !mobileOpen)
                            ? 'text-white bg-white/15 hover:bg-white/25 border-white/20'
                            : 'text-gray-700 dark:text-gray-200 bg-gray-100 hover:bg-gray-200 dark:bg-gray-800 dark:hover:bg-gray-700 border-gray-200/80 dark:border-gray-700'"
                        class="w-10 h-10 rounded-full border flex items-center justify-center transition-colors duration-150 motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 {{ $isTransparent ? 'text-white bg-white/15 border-white/20' : 'text-gray-700 dark:text-gray-200 bg-gray-100 hover:bg-gray-200 dark:bg-gray-800 dark:hover:bg-gray-700 border-gray-200/80 dark:border-gray-700' }}"
                        aria-label="Ganti tema tampilan">
                    <i class="fa-solid fa-moon hidden dark:inline text-amber-300 text-sm" aria-hidden="true"></i>
                    <i class="fa-solid fa-sun inline dark:hidden text-amber-500 text-sm" aria-hidden="true"></i>
                </button>

                @auth
                    <a href="{{ route('dashboard') }}"
                       :class="(transparentMode && !scrolled && !mobileOpen)
                           ? 'bg-white/15 hover:bg-white/25 text-white border-white/25'
                           : 'bg-white dark:bg-gray-900 hover:bg-gray-50 dark:hover:bg-gray-800 text-navy-900 dark:text-white border-gray-200 dark:border-gray-700 shadow-sm'"
                       class="inline-flex items-center gap-2 px-3.5 py-2 rounded-full border text-sm font-semibold transition-colors duration-150 motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                        <i class="fa-solid fa-circle-user text-emerald-600 dark:text-emerald-400 text-base" aria-hidden="true"></i>
                        <span class="max-w-[120px] truncate hidden sm:inline">{{ Auth::user()->name }}</span>
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       :class="(transparentMode && !scrolled && !mobileOpen)
                           ? 'text-white hover:bg-white/10'
                           : 'text-gray-700 dark:text-gray-200 hover:text-navy-900 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-800'"
                       class="hidden sm:inline-flex items-center px-3.5 py-2 rounded-full text-sm font-semibold transition-colors duration-150 motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}"
                       class="inline-flex items-center gap-1.5 text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 px-4 py-2 rounded-full shadow-sm hover:shadow-md transition-all duration-150 motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                        <i class="fa-solid fa-user-plus text-xs" aria-hidden="true"></i>
                        <span>Daftar</span>
                    </a>
                @endauth

                <!-- Mobile Hamburger Toggle -->
                <button type="button"
                        @click="mobileOpen = !mobileOpen"
                        onclick="if (!window.Alpine) { document.getElementById('mobile-global-nav')?.classList.toggle('hidden'); }"
                        :aria-expanded="mobileOpen.toString()"
                        aria-controls="mobile-global-nav"
                        aria-label="Buka menu navigasi"
                        :class="(transparentMode && !scrolled && !mobileOpen)
                            ? 'text-white hover:bg-white/15 border-white/20'
                            : 'text-navy-900 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-800 border-gray-200/80 dark:border-gray-700'"
                        class="md:hidden w-10 h-10 flex items-center justify-center rounded-full border transition-colors duration-150 motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                    <i class="fa-solid fa-bars text-base" x-show="!mobileOpen" aria-hidden="true"></i>
                    <i class="fa-solid fa-xmark text-base" x-show="mobileOpen" style="display:none;" aria-hidden="true"></i>
                </button>
            </div>

        </div>
    </div>

    <!-- Mobile Drawer Menu -->
    <div id="mobile-global-nav"
         x-show="mobileOpen"
         x-transition:enter="transition ease-out duration-200 motion-reduce:transition-none"
         x-transition:enter-start="opacity-0 -translate-y-2 motion-reduce:transform-none"
         x-transition:enter-end="opacity-100 translate-y-0 motion-reduce:transform-none"
         x-transition:leave="transition ease-in duration-150 motion-reduce:transition-none"
         x-transition:leave-start="opacity-100 translate-y-0 motion-reduce:transform-none"
         x-transition:leave-end="opacity-0 -translate-y-2 motion-reduce:transform-none"
         class="hidden md:hidden border-t border-gray-100 dark:border-gray-800 bg-white dark:bg-gray-950 px-4 py-4 space-y-1.5 shadow-xl text-navy-900 dark:text-white"
         :class="mobileOpen ? '!block' : 'hidden'">
        <nav aria-label="Menu seluler" class="space-y-1">
            @foreach($navItems as $item)
                @php $isActive = $active === $item['key']; @endphp
                <a href="{{ $item['href'] }}"
                   @if($isActive) aria-current="page" @endif
                   class="flex items-center gap-2.5 px-4 py-2.5 rounded-full text-sm font-semibold transition-colors {{ $isActive ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 underline decoration-emerald-600 underline-offset-4' : 'text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-800' }}">
                    <i class="fa-solid {{ $item['icon'] }} text-emerald-600 dark:text-emerald-400 w-4 text-center" aria-hidden="true"></i>
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>

        <div class="pt-3 mt-2 border-t border-gray-100 dark:border-gray-800 flex items-center gap-2">
            @auth
                <a href="{{ route('dashboard') }}" class="w-full text-center py-2.5 rounded-full bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-semibold text-sm">
                    Dashboard ({{ Auth::user()->name }})
                </a>
            @else
                <a href="{{ route('login') }}" class="w-1/2 text-center py-2.5 rounded-full border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 font-semibold text-sm">
                    Masuk
                </a>
                <a href="{{ route('register') }}" class="w-1/2 text-center py-2.5 rounded-full bg-emerald-600 text-white font-semibold text-sm shadow-sm">
                    Daftar
                </a>
            @endauth
        </div>
    </div>
</header>
