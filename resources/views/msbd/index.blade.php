<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Demo Live MSBD (MariaDB 11.8) â€“ Roomify</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha384-t1nt8BQoYMLFN5p42tRAtuAAFQaCQODekUVeKKZrEnEyp4H2R0RHFz0KWpmj7i8g" crossorigin="anonymous" referrerpolicy="no-referrer">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                        mono: ['JetBrains Mono', 'monospace'],
                    }
                }
            }
        };
        (function () {
            const mode = localStorage.getItem('theme_mode') || 'auto';
            const hour = (new Date().getUTCHours() + 7) % 24;
            const effective = mode === 'auto' ? (hour >= 6 && hour < 18 ? 'light' : 'dark') : mode;
            if (effective === 'dark') document.documentElement.classList.add('dark'); document.querySelector('meta[name="color-scheme"]')?.setAttribute('content', 'dark');
        })();
    </script>
    <style>
        :focus-visible {
            outline: 2px solid #2563eb;
            outline-offset: 2px;
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
                scroll-behavior: auto !important;
            }
        }
    </style>
</head>
<body class="min-h-screen flex flex-col bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100 antialiased">
    <x-navbar active="msbd" />

    <main id="main-content" class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <section aria-labelledby="msbd-heading" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-blue-700 dark:text-blue-300 mb-1">
                        Manajemen Sistem Basis Data &bull; Schema: {{ $schemaName }}
                    </p>
                    <h1 id="msbd-heading" class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                        Demo Live MariaDB 11.8 (13 Seksi Read-Only)
                    </h1>
                    <p class="mt-1 text-sm text-slate-700 dark:text-slate-300">
                        Seluruh seksi dijalankan langsung terhadap MariaDB dengan guard <code class="font-mono text-xs bg-slate-100 dark:bg-slate-800 px-1.5 py-0.5 rounded">try/catch</code> per seksi dan <code class="font-mono text-xs bg-slate-100 dark:bg-slate-800 px-1.5 py-0.5 rounded">DB::rollBack()</code> pada demo trigger.
                    </p>
                </div>
                <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-300 dark:border-emerald-700 text-emerald-800 dark:text-emerald-200 text-xs font-semibold">
                    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                    <span>Mode Aman: Read-Only + Rollback</span>
                </span>
            </div>
        </section>

        @php
            $titles = [
                's1' => '1. Ringkasan Objek Database (information_schema)',
                's2' => '2. Stored Function: fn_hitung_total(350000, 2, 0.11)',
                's3' => '3. Demo Trigger Aman (DB::transaction + DB::rollBack)',
                's4' => '4. Idempotency Stored Procedure (sp_proses_pembayaran)',
                's5' => '5. View v_booking_detail (LIMIT 5)',
                's6' => '6. Isolasi Row-Level View v_booking_own (User 1 vs User 2)',
                's7' => '7. Materialized Summary Table: mv_pendapatan_bulanan',
                's8' => '8. Daftar Event Scheduler (information_schema.EVENTS)',
                's9' => '9. Partisi Tabel audit_log (information_schema.PARTITIONS)',
                's10' => '10. Rencana Eksekusi Query Dashboard (EXPLAIN)',
                's11' => '11. Query Analitik CTE + Window (SUM OVER & LAG)',
                's12' => '12. Bukti Restore Terpisah (roomify_restore_test.bookings)',
                's13' => '13. Matriks Role Keamanan Statis (app_rw / app_report)',
            ];
        @endphp

        <div class="grid grid-cols-1 gap-6">
            {{-- Seksi 1 --}}
            <section aria-labelledby="sec-s1" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6">
                <h2 id="sec-s1" class="text-lg font-bold text-slate-900 dark:text-white mb-3">{{ $titles['s1'] }}</h2>
                @if(!$sections['s1']['ok'])
                    <p class="text-sm text-rose-700 dark:text-rose-300 font-medium"><i class="fa-solid fa-circle-exclamation mr-1" aria-hidden="true"></i> Gagal: {{ $sections['s1']['error'] }}</p>
                @else
                    @php($d = $sections['s1']['data'])
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div class="p-3 rounded-xl bg-slate-100 dark:bg-slate-800">
                            <div class="text-xs text-slate-600 dark:text-slate-300">Triggers</div>
                            <div class="text-xl font-extrabold font-mono">{{ $d['triggers'] }}</div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-100 dark:bg-slate-800">
                            <div class="text-xs text-slate-600 dark:text-slate-300">Events</div>
                            <div class="text-xl font-extrabold font-mono">{{ $d['events'] }}</div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-100 dark:bg-slate-800">
                            <div class="text-xs text-slate-600 dark:text-slate-300">Routines</div>
                            <div class="text-xl font-extrabold font-mono">{{ $d['routines'] }}</div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-100 dark:bg-slate-800">
                            <div class="text-xs text-slate-600 dark:text-slate-300">Views</div>
                            <div class="text-xl font-extrabold font-mono">{{ $d['views'] }}</div>
                        </div>
                    </div>
                @endif
            </section>

            {{-- Seksi 2 --}}
            <section aria-labelledby="sec-s2" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6">
                <h2 id="sec-s2" class="text-lg font-bold text-slate-900 dark:text-white mb-3">{{ $titles['s2'] }}</h2>
                @if(!$sections['s2']['ok'])
                    <p class="text-sm text-rose-700 dark:text-rose-300 font-medium"><i class="fa-solid fa-circle-exclamation mr-1" aria-hidden="true"></i> Gagal: {{ $sections['s2']['error'] }}</p>
                @else
                    <p class="text-sm text-slate-700 dark:text-slate-200">
                        Hasil <code class="font-mono bg-slate-100 dark:bg-slate-800 px-1.5 py-0.5 rounded">{{ $sections['s2']['data']['expression'] }}</code>:
                        <strong class="font-mono text-lg text-blue-700 dark:text-blue-300 ml-1">{{ $sections['s2']['data']['total'] }}</strong>
                    </p>
                @endif
            </section>

            {{-- Seksi 3 --}}
            <section aria-labelledby="sec-s3" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6">
                <h2 id="sec-s3" class="text-lg font-bold text-slate-900 dark:text-white mb-3">{{ $titles['s3'] }}</h2>
                @if(!$sections['s3']['ok'])
                    <p class="text-sm text-rose-700 dark:text-rose-300 font-medium"><i class="fa-solid fa-circle-exclamation mr-1" aria-hidden="true"></i> Gagal: {{ $sections['s3']['error'] }}</p>
                @else
                    @php($d = $sections['s3']['data'])
                    <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-sm">
                        <div class="p-3 rounded-xl bg-slate-100 dark:bg-slate-800">
                            <dt class="text-xs text-slate-600 dark:text-slate-300">Kolom Harga Aktif</dt>
                            <dd class="font-mono font-bold">{{ $d['price_column'] }}</dd>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-100 dark:bg-slate-800">
                            <dt class="text-xs text-slate-600 dark:text-slate-300">Total Ter-Trigger</dt>
                            <dd class="font-mono font-bold">{{ $d['triggered_total'] }}</dd>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-100 dark:bg-slate-800">
                            <dt class="text-xs text-slate-600 dark:text-slate-300">Auto Payments (pending)</dt>
                            <dd class="font-mono font-bold">{{ $d['payments_auto'] }}</dd>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-100 dark:bg-slate-800">
                            <dt class="text-xs text-slate-600 dark:text-slate-300">Audit Log</dt>
                            <dd class="font-mono text-xs font-semibold">{{ $d['audit_info'] }}</dd>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-100 dark:bg-slate-800">
                            <dt class="text-xs text-slate-600 dark:text-slate-300">COUNT Bookings Sebelum &rarr; Sesudah</dt>
                            <dd class="font-mono font-bold">{{ $d['count_before'] }} &rarr; {{ $d['count_after'] }}</dd>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-100 dark:bg-slate-800">
                            <dt class="text-xs text-slate-600 dark:text-slate-300">Status Rollback</dt>
                            <dd class="font-semibold {{ $d['rolled_back'] ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-700 dark:text-rose-300' }}">
                                <i class="fa-solid {{ $d['rolled_back'] ? 'fa-circle-check' : 'fa-triangle-exclamation' }} mr-1" aria-hidden="true"></i>
                                {{ $d['rolled_back'] ? 'Bersih (Count Tetap)' : 'Berubah' }}
                            </dd>
                        </div>
                    </dl>
                @endif
            </section>

            {{-- Seksi 4 --}}
            <section aria-labelledby="sec-s4" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6">
                <h2 id="sec-s4" class="text-lg font-bold text-slate-900 dark:text-white mb-3">{{ $titles['s4'] }}</h2>
                @if(!$sections['s4']['ok'])
                    <p class="text-sm text-rose-700 dark:text-rose-300 font-medium"><i class="fa-solid fa-circle-exclamation mr-1" aria-hidden="true"></i> Gagal: {{ $sections['s4']['error'] }}</p>
                @else
                    @php($d = $sections['s4']['data'])
                    <div class="space-y-2 text-sm">
                        <p>Booking uji (status <code class="font-mono">paid</code>): <strong class="font-mono">{{ $d['booking_code'] }}</strong></p>
                        <p>SQLSTATE: <strong class="font-mono">{{ $d['sqlstate'] ?? 'N/A' }}</strong> &mdash;
                            <span class="font-semibold {{ $d['rejected'] ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300' }}">
                                {{ $d['rejected'] ? 'Ditolak Idempotency (Sesuai Kontrak)' : 'Tidak ditolak' }}
                            </span>
                        </p>
                        <p class="p-3 rounded-xl bg-slate-100 dark:bg-slate-800 font-mono text-xs text-slate-800 dark:text-slate-100">
                            Pesan penolakan: {{ $d['message'] }}
                        </p>
                    </div>
                @endif
            </section>

            {{-- Seksi 5 --}}
            <section aria-labelledby="sec-s5" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6">
                <h2 id="sec-s5" class="text-lg font-bold text-slate-900 dark:text-white mb-3">{{ $titles['s5'] }}</h2>
                @if(!$sections['s5']['ok'])
                    <p class="text-sm text-rose-700 dark:text-rose-300 font-medium"><i class="fa-solid fa-circle-exclamation mr-1" aria-hidden="true"></i> Gagal: {{ $sections['s5']['error'] }}</p>
                @else
                    @include('msbd._table', ['columns' => $sections['s5']['data']['columns'], 'rows' => $sections['s5']['data']['rows']])
                @endif
            </section>

            {{-- Seksi 6 --}}
            <section aria-labelledby="sec-s6" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 space-y-4">
                <h2 id="sec-s6" class="text-lg font-bold text-slate-900 dark:text-white">{{ $titles['s6'] }}</h2>
                @if(!$sections['s6']['ok'])
                    <p class="text-sm text-rose-700 dark:text-rose-300 font-medium"><i class="fa-solid fa-circle-exclamation mr-1" aria-hidden="true"></i> Gagal: {{ $sections['s6']['error'] }}</p>
                @else
                    <div>
                        <h3 class="text-sm font-semibold text-slate-800 dark:text-slate-200 mb-2">User ID = 1</h3>
                        @include('msbd._table', ['columns' => $sections['s6']['data']['user_1']['columns'], 'rows' => $sections['s6']['data']['user_1']['rows'], 'emptyText' => 'User 1 belum memiliki booking di v_booking_own.'])
                    </div>
                    <div>
                        <h3 class="text-sm font-semibold text-slate-800 dark:text-slate-200 mb-2">User ID = 2</h3>
                        @include('msbd._table', ['columns' => $sections['s6']['data']['user_2']['columns'], 'rows' => $sections['s6']['data']['user_2']['rows'], 'emptyText' => 'User 2 belum memiliki booking di v_booking_own.'])
                    </div>
                @endif
            </section>

            {{-- Seksi 7..11 --}}
            @foreach(['s7', 's8', 's9', 's10', 's11'] as $key)
                <section aria-labelledby="sec-{{ $key }}" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6">
                    <h2 id="sec-{{ $key }}" class="text-lg font-bold text-slate-900 dark:text-white mb-3">{{ $titles[$key] }}</h2>
                    @if(!$sections[$key]['ok'])
                        <p class="text-sm text-rose-700 dark:text-rose-300 font-medium"><i class="fa-solid fa-circle-exclamation mr-1" aria-hidden="true"></i> Gagal: {{ $sections[$key]['error'] }}</p>
                    @else
                        @include('msbd._table', ['columns' => $sections[$key]['data']['columns'], 'rows' => $sections[$key]['data']['rows']])
                    @endif
                </section>
            @endforeach

            {{-- Seksi 12 --}}
            <section aria-labelledby="sec-s12" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6">
                <h2 id="sec-s12" class="text-lg font-bold text-slate-900 dark:text-white mb-3">{{ $titles['s12'] }}</h2>
                @if(!$sections['s12']['ok'])
                    <p class="text-sm text-amber-800 dark:text-amber-300 font-medium">
                        <i class="fa-solid fa-circle-info mr-1" aria-hidden="true"></i>
                        Tidak dapat membaca <code class="font-mono">roomify_restore_test.bookings</code> dari user runtime: {{ $sections['s12']['error'] }}
                    </p>
                @else
                    <p class="text-sm text-slate-700 dark:text-slate-200">
                        Jumlah baris <code class="font-mono">roomify_restore_test.bookings</code>:
                        <strong class="font-mono text-lg ml-1">{{ $sections['s12']['data']['count'] ?? 'NULL' }}</strong>
                    </p>
                @endif
            </section>

            {{-- Seksi 13 --}}
            <section aria-labelledby="sec-s13" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6">
                <h2 id="sec-s13" class="text-lg font-bold text-slate-900 dark:text-white mb-3">{{ $titles['s13'] }}</h2>
                @include('msbd._table', ['columns' => $sections['s13']['data']['columns'], 'rows' => $sections['s13']['data']['rows']])
            </section>
        </div>
    </main>

    <x-footer />
</body>
</html>
