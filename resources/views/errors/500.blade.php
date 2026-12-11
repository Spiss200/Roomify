<!DOCTYPE html>
<html lang="id" class="scroll-smooth motion-reduce:scroll-auto">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <script>
        try {
            const storedMode = localStorage.getItem('theme_mode');
            const wibHour = (new Date().getUTCHours() + 7) % 24;
            const autoDark = (wibHour >= 18 || wibHour < 6);
            const eff = (storedMode === 'dark' || storedMode === 'light') ? storedMode : (autoDark ? 'dark' : 'light');
            if (eff === 'dark') document.documentElement.classList.add('dark');
            document.querySelector('meta[name="color-scheme"]')?.setAttribute('content', eff);
        } catch (e) {}
    </script>
    <title>500 — Gangguan Sementara | Roomify Medan</title>
    <meta name="description" content="Terjadi kendala sementara di server Roomify. Silakan muat ulang atau kembali ke pencarian hotel di Medan.">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha384-t1nt8BQoYMLFN5p42tRAtuAAFQaCQODekUVeKKZrEnEyp4H2R0RHFz0KWpmj7i8g" crossorigin="anonymous" referrerpolicy="no-referrer">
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
                            50: '#f0f4f8', 100: '#d9e2ec', 700: '#334e68',
                            800: '#102a43', 900: '#0f172a', 950: '#090d16',
                        }
                    }
                }
            }
        };
    </script>
</head>
<body class="bg-gray-50 dark:bg-gray-950 text-navy-900 dark:text-gray-100 font-sans antialiased min-h-screen flex flex-col">
    <header class="bg-white/95 dark:bg-gray-950/95 border-b border-gray-100 dark:border-gray-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <a href="{{ url('/') }}" class="font-serif text-2xl text-navy-900 dark:text-white tracking-tight focus-visible:outline-2 focus-visible:outline-emerald-600 rounded">
                Roomify<span class="italic text-emerald-600">.</span>
            </a>
            <nav aria-label="Navigasi darurat" class="flex items-center gap-3 text-xs sm:text-sm font-semibold">
                <a href="{{ url('/search') }}" class="text-emerald-700 dark:text-emerald-400 hover:underline">Cari Hotel</a>
                <a href="{{ url('/booking/cari') }}" class="text-gray-700 dark:text-gray-300 hover:text-navy-900 dark:hover:text-white">Cek Pesanan</a>
            </nav>
        </div>
    </header>

    <main class="flex-1 flex items-center justify-center py-20 sm:py-28 px-4 sm:px-6 lg:px-8 relative overflow-hidden">
        <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-br from-emerald-50/50 via-transparent to-navy-100/40 dark:from-emerald-950/25 dark:via-transparent dark:to-navy-900/40 pointer-events-none"></div>

        <section aria-labelledby="error-500-title"
                 class="relative max-w-2xl w-full bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-3xl shadow-sm p-8 sm:p-14 text-center space-y-6">
            <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800 text-xs font-semibold uppercase tracking-widest">
                <i class="fa-solid fa-triangle-exclamation text-[11px]" aria-hidden="true"></i>
                <span>Gangguan Sistem Sementara</span>
            </span>

            <p aria-hidden="true" class="font-serif text-7xl sm:text-9xl font-normal text-navy-900/15 dark:text-white/15 leading-none select-none">
                500
            </p>

            <div class="space-y-3 -mt-6 relative">
                <h1 id="error-500-title" class="font-serif text-3xl sm:text-5xl font-normal text-navy-900 dark:text-white tracking-tight">
                    Terjadi Kendala <span class="italic text-emerald-700 dark:text-emerald-400">Sementara</span>
                </h1>
                <p class="text-sm sm:text-base text-gray-600 dark:text-gray-300 max-w-md mx-auto leading-relaxed">
                    Permintaan Anda belum dapat diproses saat ini. Data pemesanan Anda tetap aman—silakan muat ulang halaman atau kembali ke pencarian hotel.
                </p>
            </div>

            <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-2">
                <a href="{{ url('/search') }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-full bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-semibold shadow-sm transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                    <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i>
                    <span>Kembali ke Pencarian Hotel</span>
                </a>
                <button type="button"
                        onclick="window.location.reload()"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 hover:border-emerald-500 text-navy-900 dark:text-gray-100 text-sm font-semibold transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-emerald-600">
                    <i class="fa-solid fa-rotate-right text-xs text-emerald-600 dark:text-emerald-400" aria-hidden="true"></i>
                    <span>Muat Ulang Halaman</span>
                </button>
                <a href="{{ url('/') }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-3 rounded-full text-sm font-semibold text-gray-600 dark:text-gray-300 hover:text-navy-900 dark:hover:text-white transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-emerald-600">
                    <span>Beranda</span>
                </a>
            </div>
        </section>
    </main>

    <footer class="bg-gray-900 text-gray-300 text-xs py-6 text-center border-t border-gray-800">
        Roomify Medan &bull; Pemesanan Hotel Kurasi &amp; Navigasi Semantik
    </footer>
    @include('partials.roomify-polish')
</body>
</html>
