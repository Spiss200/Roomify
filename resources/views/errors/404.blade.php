<x-app-layout>
    <x-slot name="title">404 — Halaman Tidak Ditemukan | Roomify Medan</x-slot>
    <x-slot name="description">Halaman yang Anda cari tidak tersedia atau telah dipindahkan. Jelajahi 312 hotel terkurasi dan 24 landmark Medan di Roomify.</x-slot>

    <section aria-labelledby="error-404-title"
             class="relative py-20 sm:py-28 px-4 sm:px-6 lg:px-8 flex items-center justify-center min-h-[70vh] bg-gray-50 dark:bg-gray-950 overflow-hidden">
        <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-br from-emerald-50/60 via-transparent to-navy-100/40 dark:from-emerald-950/25 dark:via-transparent dark:to-navy-900/40 pointer-events-none"></div>

        <div class="relative max-w-2xl w-full bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-3xl shadow-sm p-8 sm:p-14 text-center space-y-6">
            <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-emerald-50 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-xs font-semibold uppercase tracking-widest">
                <i class="fa-solid fa-compass text-[11px]" aria-hidden="true"></i>
                <span>Navigasi Roomify Medan</span>
            </span>

            <p aria-hidden="true" class="font-serif text-7xl sm:text-9xl font-normal text-navy-900/15 dark:text-white/15 leading-none select-none">
                404
            </p>

            <div class="space-y-3 -mt-6 relative">
                <h1 id="error-404-title" class="font-serif text-3xl sm:text-5xl font-normal text-navy-900 dark:text-white tracking-tight">
                    Halaman Tidak <span class="italic text-emerald-700 dark:text-emerald-400">Ditemukan</span>
                </h1>
                <p class="text-sm sm:text-base text-gray-600 dark:text-gray-300 max-w-md mx-auto leading-relaxed">
                    Maaf, tautan yang Anda buka mungkin sudah berubah atau hotel tidak lagi terdaftar. Mari arahkan kembali perjalanan Anda di Medan.
                </p>
            </div>

            <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-2">
                <a href="{{ route('search') }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-full bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-semibold shadow-sm transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                    <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i>
                    <span>Cari Hotel di Medan</span>
                </a>
                <a href="{{ route('home') }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 hover:border-emerald-500 text-navy-900 dark:text-gray-100 text-sm font-semibold transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-emerald-600">
                    <i class="fa-solid fa-house text-xs text-emerald-600 dark:text-emerald-400" aria-hidden="true"></i>
                    <span>Kembali ke Beranda</span>
                </a>
            </div>
        </div>
    </section>
</x-app-layout>
