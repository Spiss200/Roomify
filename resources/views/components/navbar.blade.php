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
        darkMode: document.documentElement.classList.contains('dark'),
        wishCount: 0,
        init() {
            this.scrolled = window.scrollY > 24;
            this.syncThemeState();
            this.syncWishCount();
            window.addEventListener('roomify:theme-changed', () => this.syncThemeState());
            window.addEventListener('roomify:wishlist-updated', () => this.syncWishCount());
            window.addEventListener('storage', (e) => {
                if (!e.key || e.key === 'theme_mode') {
                    if (typeof window.applyRoomifyTheme === 'function') {
                        window.applyRoomifyTheme();
                    }
                    this.syncThemeState();
                }
                if (!e.key || e.key === 'roomify_wishlist') {
                    this.syncWishCount();
                }
            });
        },
        syncThemeState() {
            this.darkMode = document.documentElement.classList.contains('dark');
        },
        syncWishCount() {
            try {
                const raw = JSON.parse(localStorage.getItem('roomify_wishlist') || '[]');
                this.wishCount = Array.isArray(raw) ? raw.length : 0;
            } catch (e) {
                this.wishCount = 0;
            }
        },
        toggleDarkSwitch() {
            const nextDark = !this.darkMode;
            const nextMode = nextDark ? 'dark' : 'light';
            try {
                localStorage.setItem('theme_mode', nextMode);
            } catch (e) {}
            if (typeof window.setThemeMode === 'function') {
                window.setThemeMode(nextMode);
            } else {
                document.documentElement.classList.toggle('dark', nextDark);
                document.querySelector('meta[name=color-scheme]')?.setAttribute('content', nextMode);
                window.dispatchEvent(new CustomEvent('roomify:theme-changed', { detail: { mode: nextMode, effective: nextMode } }));
            }
            this.darkMode = nextDark;
        }
    }"
    @scroll.window.passive="scrolled = window.scrollY > 24"
    @keydown.escape.window="mobileOpen = false"
    :class="(transparentMode && !scrolled && !mobileOpen)
        ? 'bg-transparent border-transparent text-white shadow-none'
        : 'bg-white/95 dark:bg-gray-950/95 backdrop-blur-md border-gray-100 dark:border-gray-800 text-navy-900 dark:text-white ' + (scrolled ? 'shadow-md' : 'shadow-sm')"
    class="{{ $isOverlay ? 'fixed inset-x-0 top-0 z-50' : 'sticky top-0 z-40' }} border-b transition-colors duration-300 motion-reduce:transition-none {{ $isTransparent ? 'bg-transparent border-transparent text-white' : 'bg-white/95 dark:bg-gray-950/95 backdrop-blur-md border-gray-100 dark:border-gray-800 text-navy-900 dark:text-white shadow-sm' }}"
>
    <div class="w-full px-6 lg:px-8">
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
                        ['key' => 'msbd',      'label' => 'Database',     'href' => route('msbd.index'),     'icon' => 'fa-database'],
                    ];
                @endphp

                @foreach($navItems as $item)
                    @php $isActive = $active === $item['key']; @endphp
                    <a href="{{ $item['href'] }}"
                       @if($isActive) aria-current="page" @endif
                       :class="(transparentMode && !scrolled && !mobileOpen)
                           ? '{{ $isActive ? 'bg-white/20 text-white font-semibold underline decoration-emerald-400 decoration-2 underline-offset-4' : 'text-white/90 hover:text-white hover:bg-white/10' }}'
                           : '{{ $isActive ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-semibold underline decoration-emerald-600 decoration-2 underline-offset-4' : 'text-gray-700 dark:text-gray-200 hover:text-navy-900 dark:hover:text-white hover:bg-gray-100/80 dark:hover:bg-gray-800/70' }}'"
                       class="px-3 lg:px-4 py-2 rounded-full text-sm font-medium whitespace-nowrap transition-colors duration-150 motion-reduce:transition-none inline-flex items-center gap-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 {{ $isTransparent ? ($isActive ? 'bg-white/20 text-white font-semibold' : 'text-white/90 hover:text-white') : ($isActive ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-semibold underline decoration-emerald-600 decoration-2 underline-offset-4' : 'text-gray-700 dark:text-gray-200 hover:text-navy-900 dark:hover:text-white hover:bg-gray-100/80 dark:hover:bg-gray-800/70') }}">
                        <i class="fa-solid {{ $item['icon'] }} text-xs opacity-80" aria-hidden="true"></i>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <!-- Right Actions -->
            <div class="flex items-center gap-2 shrink-0">
                <!-- Wishlist Heart Link (Public localStorage) -->
                <a href="{{ route('wishlist') }}"
                   @if($active === 'wishlist') aria-current="page" @endif
                   :aria-label="'Lihat Wishlist hotel favorit (' + wishCount + ' tersimpan)'"
                   title="Wishlist Hotel Tersimpan"
                   :class="(transparentMode && !scrolled && !mobileOpen)
                       ? 'bg-white/15 hover:bg-white/25 text-white border-white/25'
                       : '{{ $active === 'wishlist' ? 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border-rose-300 dark:border-rose-800' : 'bg-white dark:bg-gray-900 hover:bg-gray-50 dark:hover:bg-gray-800 text-navy-900 dark:text-gray-200 border-gray-200 dark:border-gray-700' }}'"
                   class="relative w-10 h-10 rounded-full border flex items-center justify-center transition-colors duration-150 motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                    <i class="{{ $active === 'wishlist' ? 'fa-solid text-rose-600 dark:text-rose-400' : 'fa-regular' }} fa-heart text-sm" aria-hidden="true"></i>
                    <span x-show="wishCount > 0"
                          x-cloak
                          x-text="wishCount > 99 ? '99+' : wishCount"
                          class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-600 text-white text-[10px] font-bold flex items-center justify-center shadow-sm tabular-nums"></span>
                </a>

                <!-- Dark Mode Switch (role="switch", syncs localStorage & html.dark) -->
                <button type="button"
                        role="switch"
                        :aria-checked="darkMode.toString()"
                        :aria-label="darkMode ? 'Mode gelap aktif, aktifkan mode terang' : 'Mode terang aktif, aktifkan mode gelap'"
                        :title="darkMode ? 'Pindah ke Mode Terang' : 'Pindah ke Mode Gelap'"
                        @click="toggleDarkSwitch()"
                        :class="(transparentMode && !scrolled && !mobileOpen)
                            ? (darkMode ? 'bg-emerald-600/90 border-white/30' : 'bg-white/20 border-white/30')
                            : (darkMode ? 'bg-emerald-700 border-emerald-600' : 'bg-gray-200 border-gray-300')"
                        class="relative inline-flex items-center w-14 h-8 p-1 rounded-full border transition-colors duration-200 motion-reduce:transition-none cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 bg-gray-200 border-gray-300">
                    <span aria-hidden="true"
                          :class="darkMode ? 'translate-x-6 bg-navy-900 text-amber-300' : 'translate-x-0 bg-white text-amber-500'"
                          class="w-6 h-6 rounded-full shadow-sm flex items-center justify-center transition-transform duration-200 motion-reduce:transition-none motion-reduce:transform-none">
                        <i class="fa-solid fa-moon text-[11px]" x-show="darkMode" x-cloak></i>
                        <i class="fa-solid fa-sun text-[11px]" x-show="!darkMode"></i>
                    </span>
                    <span class="sr-only" x-text="darkMode ? 'Mode Gelap Aktif' : 'Mode Terang Aktif'"></span>
                </button>

                @auth
                    <div class="hidden sm:flex sm:items-center sm:ms-6">
                        <x-dropdown align="right" width="48">
                            <x-slot name="trigger">
                                <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150">
                                    <div>{{ Auth::user()->name }}</div>

                                    <div class="ms-1">
                                        <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                        </svg>
                                    </div>
                                </button>
                            </x-slot>

                            <x-slot name="content">
                                <div class="px-4 py-3">
                                    <p class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ Auth::user()->name }}</p>
                                    <p class="text-sm text-gray-500 dark:text-gray-400 truncate">{{ Auth::user()->email }}</p>
                                </div>
                                <div class="border-t border-gray-200 dark:border-gray-600"></div>
                                <x-dropdown-link :href="route('profile.edit')">
                                    <i class="fa-solid fa-user-pen w-5 h-5 mr-2"></i>
                                    {{ __('Profile') }}
                                </x-dropdown-link>

                                <!-- Authentication -->
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf

                                    <x-dropdown-link :href="route('logout')"
                                            onclick="event.preventDefault();
                                                        this.closest('form').submit();">
                                        <i class="fa-solid fa-right-from-bracket w-5 h-5 mr-2"></i>
                                        {{ __('Log Out') }}
                                    </x-dropdown-link>
                                </form>
                            </x-slot>
                        </x-dropdown>
                    </div>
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
                <form method="POST" action="{{ route('logout') }}" class="w-full">
                    @csrf
                    <button type="submit" class="w-full text-center py-2.5 rounded-full bg-red-500 text-white font-semibold text-sm">Log Out</button>
                </form>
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