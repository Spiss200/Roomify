<x-app-layout nav-active="msbd">
    <x-slot name="title">Database Live Demo (MariaDB 11.8 MSBD) — Roomify</x-slot>
    <x-slot name="description">Demonstrasi langsung 13 arsitektur Manajemen Sistem Basis Data Roomify di MariaDB 11.8 secara read-only dan rollback aman.</x-slot>

    @php
        $titles = [
            's1'  => ['01', 'Ringkasan Objek Database', 'information_schema (Triggers, Events, Routines, Views)'],
            's2'  => ['02', 'Stored Function Harga', 'fn_hitung_total(350000, 2, 0.11)'],
            's3'  => ['03', 'Demo Trigger Otomatis Aman', 'DB::transaction + DB::rollBack tanpa mengubah data hidup'],
            's4'  => ['04', 'Idempotency Stored Procedure', 'sp_proses_pembayaran menolak double payment (SQLSTATE 45000)'],
            's5'  => ['05', 'View Detail Booking', 'v_booking_detail (LIMIT 5)'],
            's6'  => ['06', 'Isolasi Row-Level Security', 'Perbandingan konteks app_session_user (User 1 vs User 2)'],
            's7'  => ['07', 'Materialized Summary Table', 'mv_pendapatan_bulanan'],
            's8'  => ['08', 'Event Scheduler Otomatis', 'information_schema.EVENTS'],
            's9'  => ['09', 'Partisi Tabel Audit Log', 'information_schema.PARTITIONS (Range / List)'],
            's10' => ['10', 'Execution Plan Query Dashboard', 'EXPLAIN analisis pemakaian indeks'],
            's11' => ['11', 'SQL Analitik CTE + Window', 'Recursive CTE, SUM() OVER, dan LAG()'],
            's12' => ['12', 'Bukti Restore & Verifikasi PITR', 'roomify_restore_test.bookings'],
            's13' => ['13', 'Matriks Least-Privilege RBAC', 'Kontrol hak akses role aplikasi (app_rw / app_report)'],
        ];
        $passedCount = collect($sections ?? [])->where('ok', true)->count();
        $totalSections = count($sections ?? []);
    @endphp

    <div class="bg-gray-50 dark:bg-gray-950 min-h-screen">
        <!-- Editorial Hero Header -->
        <section aria-labelledby="msbd-heading" class="relative overflow-hidden bg-navy-900 text-white border-b border-gray-800">
            <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-br from-navy-950 via-navy-900 to-emerald-950/80"></div>
            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
                <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                    <div class="max-w-3xl space-y-3">
                        <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-emerald-500/15 border border-emerald-400/30 text-emerald-300 text-xs font-semibold tracking-wider uppercase">
                            <i class="fa-solid fa-database text-[11px]" aria-hidden="true"></i>
                            <span>Manajemen Sistem Basis Data &bull; Schema: {{ $schemaName }}</span>
                        </div>
                        <h1 id="msbd-heading" class="font-serif text-3xl sm:text-5xl font-normal tracking-tight leading-tight text-white">
                            Demo Live <span class="italic text-emerald-400">MariaDB 11.8</span>
                        </h1>
                        <p class="text-sm sm:text-base text-gray-300 leading-relaxed max-w-2xl">
                            Eksplorasi langsung 13 objek dan mekanisme basis data Roomify secara <code class="font-mono text-xs bg-white/10 text-emerald-300 px-2 py-0.5 rounded-full">read-only</code> dengan guard <code class="font-mono text-xs bg-white/10 text-emerald-300 px-2 py-0.5 rounded-full">try/catch</code> per seksi serta <code class="font-mono text-xs bg-white/10 text-emerald-300 px-2 py-0.5 rounded-full">DB::rollBack()</code> pada simulasi trigger.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 shrink-0">
                        <div class="px-4 py-2.5 rounded-2xl bg-white/10 backdrop-blur-md border border-white/15">
                            <span class="block text-[11px] uppercase tracking-wider text-gray-300 font-semibold">Status Seksi</span>
                            <span class="font-serif text-2xl text-emerald-300 tabular-nums">{{ $passedCount }}/{{ $totalSections }} Aktif</span>
                        </div>
                        <div class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-emerald-700/90 border border-emerald-500/40 text-white text-xs font-semibold shadow-sm">
                            <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                            <span>Mode Aman: Read-Only + Rollback</span>
                        </div>
                    </div>
                </div>

                <!-- Quick Section Jump Rail -->
                <nav aria-label="Navigasi seksi demo database" class="mt-8 pt-6 border-t border-white/10 flex items-center gap-2 overflow-x-auto pb-1">
                    <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider mr-1 shrink-0">Lompat ke:</span>
                    @foreach($titles as $k => [$num, $label])
                        <a href="#sec-{{ $k }}"
                           class="px-3 py-1.5 rounded-full text-xs font-medium whitespace-nowrap bg-white/10 hover:bg-emerald-600 text-gray-200 hover:text-white border border-white/10 transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-emerald-400">
                            {{ $num }}. {{ $label }}
                        </a>
                    @endforeach
                </nav>
            </div>
        </section>

        <!-- Main Demo Grid -->
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-6">

            {{-- Seksi 1: Summary Cards --}}
            <section id="sec-s1" aria-labelledby="heading-s1" class="scroll-mt-28 bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-2xl p-6 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                    <div class="flex items-center gap-3">
                        <span class="w-9 h-9 rounded-full bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 font-mono text-xs font-bold flex items-center justify-center shrink-0">
                            {{ $titles['s1'][0] }}
                        </span>
                        <div>
                            <h2 id="heading-s1" class="font-serif text-xl sm:text-2xl text-navy-900 dark:text-white">{{ $titles['s1'][1] }}</h2>
                            <p class="text-xs text-gray-600 dark:text-gray-400">{{ $titles['s1'][2] }}</p>
                        </div>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold {{ ($sections['s1']['ok'] ?? false) ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                        {{ ($sections['s1']['ok'] ?? false) ? 'Terverifikasi' : 'Perlu Cek' }}
                    </span>
                </div>

                @if(!$sections['s1']['ok'])
                    <p class="text-sm text-rose-700 dark:text-rose-300 font-medium">
                        <i class="fa-solid fa-circle-exclamation mr-1" aria-hidden="true"></i> Gagal: {{ $sections['s1']['error'] }}
                    </p>
                @else
                    @php($d = $sections['s1']['data'])
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                        <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-800/80 border border-gray-100 dark:border-gray-800">
                            <div class="text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Triggers</div>
                            <div class="font-serif text-3xl text-navy-900 dark:text-white mt-1 tabular-nums">{{ $d['triggers'] }}</div>
                        </div>
                        <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-800/80 border border-gray-100 dark:border-gray-800">
                            <div class="text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Events</div>
                            <div class="font-serif text-3xl text-navy-900 dark:text-white mt-1 tabular-nums">{{ $d['events'] }}</div>
                        </div>
                        <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-800/80 border border-gray-100 dark:border-gray-800">
                            <div class="text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Routines</div>
                            <div class="font-serif text-3xl text-navy-900 dark:text-white mt-1 tabular-nums">{{ $d['routines'] }}</div>
                        </div>
                        <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-800/80 border border-gray-100 dark:border-gray-800">
                            <div class="text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Views</div>
                            <div class="font-serif text-3xl text-emerald-700 dark:text-emerald-400 mt-1 tabular-nums">{{ $d['views'] }}</div>
                        </div>
                    </div>
                @endif
            </section>

            {{-- Seksi 2: Stored Function --}}
            <section id="sec-s2" aria-labelledby="heading-s2" class="scroll-mt-28 bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-2xl p-6 shadow-sm">
                <div class="flex items-center gap-3 mb-4">
                    <span class="w-9 h-9 rounded-full bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 font-mono text-xs font-bold flex items-center justify-center shrink-0">
                        {{ $titles['s2'][0] }}
                    </span>
                    <div>
                        <h2 id="heading-s2" class="font-serif text-xl sm:text-2xl text-navy-900 dark:text-white">{{ $titles['s2'][1] }}</h2>
                        <p class="text-xs text-gray-600 dark:text-gray-400">{{ $titles['s2'][2] }}</p>
                    </div>
                </div>
                @if(!$sections['s2']['ok'])
                    <p class="text-sm text-rose-700 dark:text-rose-300 font-medium"><i class="fa-solid fa-circle-exclamation mr-1" aria-hidden="true"></i> Gagal: {{ $sections['s2']['error'] }}</p>
                @else
                    <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-800/80 border border-gray-100 dark:border-gray-800 flex flex-wrap items-center justify-between gap-3">
                        <div class="text-sm text-gray-700 dark:text-gray-300">
                            Ekspresi SQL: <code class="font-mono text-xs bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 px-2.5 py-1 rounded-lg ml-1">{{ $sections['s2']['data']['expression'] }}</code>
                        </div>
                        <div class="font-serif text-2xl sm:text-3xl text-emerald-700 dark:text-emerald-400 tabular-nums">
                            {{ $sections['s2']['data']['total'] }}
                        </div>
                    </div>
                @endif
            </section>

            {{-- Seksi 3: Trigger Rollback Demo --}}
            <section id="sec-s3" aria-labelledby="heading-s3" class="scroll-mt-28 bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-2xl p-6 shadow-sm">
                <div class="flex items-center gap-3 mb-4">
                    <span class="w-9 h-9 rounded-full bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 font-mono text-xs font-bold flex items-center justify-center shrink-0">
                        {{ $titles['s3'][0] }}
                    </span>
                    <div>
                        <h2 id="heading-s3" class="font-serif text-xl sm:text-2xl text-navy-900 dark:text-white">{{ $titles['s3'][1] }}</h2>
                        <p class="text-xs text-gray-600 dark:text-gray-400">{{ $titles['s3'][2] }}</p>
                    </div>
                </div>
                @if(!$sections['s3']['ok'])
                    <p class="text-sm text-rose-700 dark:text-rose-300 font-medium"><i class="fa-solid fa-circle-exclamation mr-1" aria-hidden="true"></i> Gagal: {{ $sections['s3']['error'] }}</p>
                @else
                    @php($d = $sections['s3']['data'])
                    <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-sm">
                        <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-800/80 border border-gray-100 dark:border-gray-800">
                            <dt class="text-xs text-gray-600 dark:text-gray-400 font-medium">Kolom Harga Aktif</dt>
                            <dd class="font-mono font-bold text-navy-900 dark:text-white mt-1">{{ $d['price_column'] }}</dd>
                        </div>
                        <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-800/80 border border-gray-100 dark:border-gray-800">
                            <dt class="text-xs text-gray-600 dark:text-gray-400 font-medium">Total Ter-Trigger</dt>
                            <dd class="font-mono font-bold text-emerald-700 dark:text-emerald-400 mt-1 tabular-nums">{{ $d['triggered_total'] }}</dd>
                        </div>
                        <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-800/80 border border-gray-100 dark:border-gray-800">
                            <dt class="text-xs text-gray-600 dark:text-gray-400 font-medium">Auto Payments (pending)</dt>
                            <dd class="font-mono font-bold text-navy-900 dark:text-white mt-1">{{ $d['payments_auto'] }}</dd>
                        </div>
                        <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-800/80 border border-gray-100 dark:border-gray-800">
                            <dt class="text-xs text-gray-600 dark:text-gray-400 font-medium">Audit Log</dt>
                            <dd class="font-mono text-xs font-semibold text-navy-900 dark:text-gray-200 mt-1">{{ $d['audit_info'] }}</dd>
                        </div>
                        <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-800/80 border border-gray-100 dark:border-gray-800">
                            <dt class="text-xs text-gray-600 dark:text-gray-400 font-medium">COUNT Bookings Sebelum &rarr; Sesudah</dt>
                            <dd class="font-mono font-bold text-navy-900 dark:text-white mt-1 tabular-nums">{{ $d['count_before'] }} &rarr; {{ $d['count_after'] }}</dd>
                        </div>
                        <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-800/80 border border-gray-100 dark:border-gray-800">
                            <dt class="text-xs text-gray-600 dark:text-gray-400 font-medium">Status Rollback</dt>
                            <dd class="font-semibold mt-1 {{ $d['rolled_back'] ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-300' }}">
                                <i class="fa-solid {{ $d['rolled_back'] ? 'fa-circle-check' : 'fa-triangle-exclamation' }} mr-1" aria-hidden="true"></i>
                                {{ $d['rolled_back'] ? 'Bersih (Count Tetap)' : 'Berubah' }}
                            </dd>
                        </div>
                    </dl>
                @endif
            </section>

            {{-- Seksi 4: Idempotency Stored Procedure --}}
            <section id="sec-s4" aria-labelledby="heading-s4" class="scroll-mt-28 bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-2xl p-6 shadow-sm">
                <div class="flex items-center gap-3 mb-4">
                    <span class="w-9 h-9 rounded-full bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 font-mono text-xs font-bold flex items-center justify-center shrink-0">
                        {{ $titles['s4'][0] }}
                    </span>
                    <div>
                        <h2 id="heading-s4" class="font-serif text-xl sm:text-2xl text-navy-900 dark:text-white">{{ $titles['s4'][1] }}</h2>
                        <p class="text-xs text-gray-600 dark:text-gray-400">{{ $titles['s4'][2] }}</p>
                    </div>
                </div>
                @if(!$sections['s4']['ok'])
                    <p class="text-sm text-rose-700 dark:text-rose-300 font-medium"><i class="fa-solid fa-circle-exclamation mr-1" aria-hidden="true"></i> Gagal: {{ $sections['s4']['error'] }}</p>
                @else
                    @php($d = $sections['s4']['data'])
                    <div class="space-y-3 text-sm">
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="px-3 py-1 rounded-full bg-gray-100 dark:bg-gray-800 text-xs font-medium text-navy-900 dark:text-gray-200">
                                Booking uji (<code class="font-mono">paid</code>): <strong class="font-mono">{{ $d['booking_code'] }}</strong>
                            </span>
                            <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $d['rejected'] ? 'bg-emerald-50 dark:bg-emerald-950/70 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                                SQLSTATE {{ $d['sqlstate'] ?? 'N/A' }} &mdash; {{ $d['rejected'] ? 'Ditolak Idempotency (Sesuai Kontrak)' : 'Tidak ditolak' }}
                            </span>
                        </div>
                        <p class="p-3.5 rounded-xl bg-gray-50 dark:bg-gray-800 font-mono text-xs text-navy-900 dark:text-gray-100 border border-gray-100 dark:border-gray-700">
                            Pesan penolakan: {{ $d['message'] }}
                        </p>
                    </div>
                @endif
            </section>

            {{-- Seksi 5: View Detail --}}
            <section id="sec-s5" aria-labelledby="heading-s5" class="scroll-mt-28 bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-2xl p-6 shadow-sm">
                <div class="flex items-center gap-3 mb-4">
                    <span class="w-9 h-9 rounded-full bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 font-mono text-xs font-bold flex items-center justify-center shrink-0">
                        {{ $titles['s5'][0] }}
                    </span>
                    <div>
                        <h2 id="heading-s5" class="font-serif text-xl sm:text-2xl text-navy-900 dark:text-white">{{ $titles['s5'][1] }}</h2>
                        <p class="text-xs text-gray-600 dark:text-gray-400">{{ $titles['s5'][2] }}</p>
                    </div>
                </div>
                @if(!$sections['s5']['ok'])
                    <p class="text-sm text-rose-700 dark:text-rose-300 font-medium"><i class="fa-solid fa-circle-exclamation mr-1" aria-hidden="true"></i> Gagal: {{ $sections['s5']['error'] }}</p>
                @else
                    @include('msbd._table', ['columns' => $sections['s5']['data']['columns'], 'rows' => $sections['s5']['data']['rows'], 'caption' => $titles['s5'][1]])
                @endif
            </section>

            {{-- Seksi 6: Row-Level View Isolation --}}
            <section id="sec-s6" aria-labelledby="heading-s6" class="scroll-mt-28 bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-2xl p-6 shadow-sm space-y-5">
                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-full bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 font-mono text-xs font-bold flex items-center justify-center shrink-0">
                        {{ $titles['s6'][0] }}
                    </span>
                    <div>
                        <h2 id="heading-s6" class="font-serif text-xl sm:text-2xl text-navy-900 dark:text-white">{{ $titles['s6'][1] }}</h2>
                        <p class="text-xs text-gray-600 dark:text-gray-400">{{ $titles['s6'][2] }}</p>
                    </div>
                </div>
                @if(!$sections['s6']['ok'])
                    <p class="text-sm text-rose-700 dark:text-rose-300 font-medium"><i class="fa-solid fa-circle-exclamation mr-1" aria-hidden="true"></i> Gagal: {{ $sections['s6']['error'] }}</p>
                @else
                    <div class="space-y-4">
                        <div>
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-emerald-700 dark:text-emerald-400 mb-2">Konteks Session User ID = 1</h3>
                            @include('msbd._table', ['columns' => $sections['s6']['data']['user_1']['columns'], 'rows' => $sections['s6']['data']['user_1']['rows'], 'emptyText' => 'User 1 belum memiliki booking di v_booking_own.', 'caption' => 'Data v_booking_own untuk User 1'])
                        </div>
                        <div>
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-navy-800 dark:text-gray-300 mb-2">Konteks Session User ID = 2</h3>
                            @include('msbd._table', ['columns' => $sections['s6']['data']['user_2']['columns'], 'rows' => $sections['s6']['data']['user_2']['rows'], 'emptyText' => 'User 2 belum memiliki booking di v_booking_own.', 'caption' => 'Data v_booking_own untuk User 2'])
                        </div>
                    </div>
                @endif
            </section>

            {{-- Seksi 7..11 --}}
            @foreach(['s7', 's8', 's9', 's10', 's11'] as $key)
                <section id="sec-{{ $key }}" data-reveal aria-labelledby="heading-{{ $key }}" class="scroll-mt-28 bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-2xl p-6 shadow-sm">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-9 h-9 rounded-full bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 font-mono text-xs font-bold flex items-center justify-center shrink-0">
                            {{ $titles[$key][0] }}
                        </span>
                        <div>
                            <h2 id="heading-{{ $key }}" class="font-serif text-xl sm:text-2xl text-navy-900 dark:text-white">{{ $titles[$key][1] }}</h2>
                            <p class="text-xs text-gray-600 dark:text-gray-400">{{ $titles[$key][2] }}</p>
                        </div>
                    </div>
                    @if(!$sections[$key]['ok'])
                        <p class="text-sm text-rose-700 dark:text-rose-300 font-medium"><i class="fa-solid fa-circle-exclamation mr-1" aria-hidden="true"></i> Gagal: {{ $sections[$key]['error'] }}</p>
                    @else
                        @include('msbd._table', ['columns' => $sections[$key]['data']['columns'], 'rows' => $sections[$key]['data']['rows'], 'caption' => $titles[$key][1]])
                    @endif
                </section>
            @endforeach

            {{-- Seksi 12: Restore Proof --}}
            <section id="sec-s12" aria-labelledby="heading-s12" class="scroll-mt-28 bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-2xl p-6 shadow-sm">
                <div class="flex items-center gap-3 mb-4">
                    <span class="w-9 h-9 rounded-full bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 font-mono text-xs font-bold flex items-center justify-center shrink-0">
                        {{ $titles['s12'][0] }}
                    </span>
                    <div>
                        <h2 id="heading-s12" class="font-serif text-xl sm:text-2xl text-navy-900 dark:text-white">{{ $titles['s12'][1] }}</h2>
                        <p class="text-xs text-gray-600 dark:text-gray-400">{{ $titles['s12'][2] }}</p>
                    </div>
                </div>
                @if(!$sections['s12']['ok'])
                    <p class="text-sm text-amber-800 dark:text-amber-300 font-medium">
                        <i class="fa-solid fa-circle-info mr-1" aria-hidden="true"></i>
                        Tidak dapat membaca <code class="font-mono">roomify_restore_test.bookings</code> dari user runtime: {{ $sections['s12']['error'] }}
                    </p>
                @else
                    <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-800/80 border border-gray-100 dark:border-gray-800 flex items-center justify-between">
                        <span class="text-sm text-gray-700 dark:text-gray-300">Jumlah baris <code class="font-mono">roomify_restore_test.bookings</code></span>
                        <strong class="font-serif text-2xl text-emerald-700 dark:text-emerald-400 tabular-nums">{{ $sections['s12']['data']['count'] ?? 'NULL' }}</strong>
                    </div>
                @endif
            </section>

            {{-- Seksi 13: Static RBAC Matrix --}}
            <section id="sec-s13" aria-labelledby="heading-s13" class="scroll-mt-28 bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-2xl p-6 shadow-sm">
                <div class="flex items-center gap-3 mb-4">
                    <span class="w-9 h-9 rounded-full bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 font-mono text-xs font-bold flex items-center justify-center shrink-0">
                        {{ $titles['s13'][0] }}
                    </span>
                    <div>
                        <h2 id="heading-s13" class="font-serif text-xl sm:text-2xl text-navy-900 dark:text-white">{{ $titles['s13'][1] }}</h2>
                        <p class="text-xs text-gray-600 dark:text-gray-400">{{ $titles['s13'][2] }}</p>
                    </div>
                </div>
                @include('msbd._table', ['columns' => $sections['s13']['data']['columns'], 'rows' => $sections['s13']['data']['rows'], 'caption' => $titles['s13'][1]])
            </section>

        </div>
    </div>
</x-app-layout>
