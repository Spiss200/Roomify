<x-app-layout nav-active="lookup">
    <x-slot name="title">Cek &amp; Kelola Pemesanan — Roomify Medan</x-slot>
    <x-slot name="description">Cari status pemesanan hotel Roomify menggunakan kode booking dan alamat email Anda untuk melihat timeline, mencetak e-voucher, atau mengelola pembatalan.</x-slot>

    <div x-data="{ lookupLoading: false, manageLoading: false }" class="bg-gray-50 dark:bg-gray-950 min-h-screen">
        <!-- Editorial Hero Header (hidden on print) -->
        <section aria-labelledby="lookup-hero-heading" class="relative overflow-hidden bg-navy-900 text-white border-b border-gray-800 print:hidden">
            <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-br from-navy-950 via-navy-900 to-emerald-950/85"></div>
            <div class="relative max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-14">
                <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-gray-300 mb-5">
                    <a href="{{ route('home') }}" class="hover:text-emerald-300 transition-colors focus-visible:outline-2 focus-visible:outline-emerald-400 rounded">Beranda</a>
                    <i class="fa-solid fa-chevron-right text-[9px] text-gray-500" aria-hidden="true"></i>
                    <span class="font-semibold text-white">Cek Pemesanan</span>
                </nav>

                <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-emerald-500/15 border border-emerald-400/30 text-emerald-300 text-xs font-semibold uppercase tracking-widest mb-3">
                    <i class="fa-solid fa-ticket text-[11px]" aria-hidden="true"></i>
                    <span>Portal Tamu &bull; Verifikasi Email Hash</span>
                </span>
                <h1 id="lookup-hero-heading" class="font-serif text-3xl sm:text-5xl font-normal tracking-tight leading-tight text-white">
                    Cek &amp; Kelola <span class="italic text-emerald-400">Pemesanan</span>
                </h1>
                <p class="text-sm sm:text-base text-gray-300 leading-relaxed mt-2 max-w-2xl">
                    Masukkan kode pemesanan (<code class="font-mono text-xs bg-white/10 text-emerald-300 px-2 py-0.5 rounded-full">RMF-...</code>) dan email yang digunakan saat checkout untuk melihat status, timeline, dan e-voucher Anda.
                </p>
            </div>
        </section>

        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
            <!-- Lookup Search Card (hidden on print) -->
            <section aria-labelledby="lookup-form-heading" class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-100 dark:border-gray-800 shadow-sm p-6 sm:p-8 print:hidden">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                    <div>
                        <h2 id="lookup-form-heading" class="font-serif text-2xl text-navy-900 dark:text-white">Verifikasi Pemesanan Tamu</h2>
                        <p class="text-xs text-gray-600 dark:text-gray-400 mt-0.5">Maksimal 5 percobaan pencarian per menit demi keamanan privasi data Anda.</p>
                    </div>
                    <!-- Consistent Skeleton Loaders (Lookup & Manage Booking) -->
            <div id="lookup-skeleton"
                 x-show="lookupLoading"
                 x-cloak
                 role="status"
                 aria-live="polite"
                 aria-label="Memuat hasil pencarian pemesanan"
                 class="space-y-6 print:hidden">
                <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-100 dark:border-gray-800 shadow-sm p-6 sm:p-8 space-y-5">
                    <div class="flex items-center justify-between gap-4">
                        <div class="space-y-2 flex-1">
                            <div class="h-6 w-52 rounded-full bg-gray-200 dark:bg-gray-800 animate-pulse motion-reduce:animate-none"></div>
                            <div class="h-3.5 w-36 rounded-full bg-gray-200 dark:bg-gray-800 animate-pulse motion-reduce:animate-none"></div>
                        </div>
                        <div class="h-8 w-40 rounded-full bg-gray-200 dark:bg-gray-800 animate-pulse motion-reduce:animate-none"></div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        @for($s = 0; $s < 3; $s++)
                            <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-800/70 border border-gray-100 dark:border-gray-800 space-y-2">
                                <div class="h-4 w-32 rounded-full bg-gray-200 dark:bg-gray-700 animate-pulse motion-reduce:animate-none"></div>
                                <div class="h-3 w-24 rounded-full bg-gray-200 dark:bg-gray-700 animate-pulse motion-reduce:animate-none"></div>
                            </div>
                        @endfor
                    </div>
                </div>
            </div>

            <div id="manage-booking-skeleton"
                 x-show="manageLoading"
                 x-cloak
                 role="status"
                 aria-live="polite"
                 aria-label="Memperbarui status pemesanan dan e-voucher"
                 class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-100 dark:border-gray-800 shadow-sm overflow-hidden print:hidden">
                <div class="px-6 py-5 bg-navy-900/90 flex items-center justify-between">
                    <div class="space-y-2">
                        <div class="h-3 w-36 rounded-full bg-white/20 animate-pulse motion-reduce:animate-none"></div>
                        <div class="h-7 w-48 rounded-full bg-white/25 animate-pulse motion-reduce:animate-none"></div>
                    </div>
                    <div class="h-9 w-28 rounded-full bg-white/15 animate-pulse motion-reduce:animate-none"></div>
                </div>
                <div class="p-6 sm:p-8 space-y-4">
                    <div class="h-5 w-1/2 rounded-full bg-gray-200 dark:bg-gray-800 animate-pulse motion-reduce:animate-none"></div>
                    <div class="h-24 w-full rounded-2xl bg-gray-200 dark:bg-gray-800 animate-pulse motion-reduce:animate-none"></div>
                </div>
            </div>

            @if($booking)
                        <form action="{{ route('booking.lookup.reset') }}" method="POST" @submit="manageLoading = true">
                            @csrf
                            <button type="submit"
                                    :disabled="manageLoading"
                                    class="px-4 py-2 rounded-full border border-gray-200 dark:border-gray-700 text-xs font-semibold text-gray-700 dark:text-gray-200 hover:border-emerald-500 hover:text-emerald-700 disabled:opacity-60 transition-colors">
                                Cari Pesanan Lain
                            </button>
                        </form>
                    @endif
                </div>

                @if(session('status'))
                    <div role="status" class="mb-5 p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm flex items-start gap-2.5">
                        <i class="fa-solid fa-circle-check mt-0.5 shrink-0" aria-hidden="true"></i>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if($errors->has('lookup') || $errors->has('cancel'))
                    <div role="alert" class="mb-5 p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-sm flex items-start gap-2.5">
                        <i class="fa-solid fa-circle-exclamation mt-0.5 shrink-0" aria-hidden="true"></i>
                        <span>{{ $errors->first('lookup') ?: $errors->first('cancel') }}</span>
                    </div>
                @endif

                <search>
                    <form action="{{ route('booking.lookup.search') }}"
                          method="POST"
                          aria-labelledby="lookup-form-heading"
                          x-data="{ submitting: false }"
                          @submit="submitting = true; lookupLoading = true"
                          class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
                        @csrf
                        <div class="md:col-span-5 space-y-1.5">
                            <label for="booking_code" class="block text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                Kode Pemesanan <span aria-hidden="true" class="text-rose-600">*</span>
                            </label>
                            <input type="text"
                                   id="booking_code"
                                   name="booking_code"
                                   value="{{ $prefillCode }}"
                                   required
                                   maxlength="64"
                                   autocomplete="off"
                                   autocorrect="off"
                                   autocapitalize="none"
                                   spellcheck="false"
                                   enterkeyhint="next"
                                   aria-describedby="booking-code-hint @error('booking_code') booking-code-error @enderror"
                                   @error('booking_code') aria-invalid="true" @enderror
                                   placeholder="Contoh: RMF-20261201-ABCD"
                                   class="w-full min-h-[48px] px-4 py-2.5 rounded-xl bg-gray-50 dark:bg-gray-800 border border-gray-300 dark:border-gray-700 text-sm font-mono uppercase text-navy-900 dark:text-white placeholder-gray-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                            <p id="booking-code-hint" class="text-[11px] text-gray-500 dark:text-gray-400">Kode tertera pada halaman sukses dan email voucher.</p>
                            @error('booking_code')
                                <p id="booking-code-error" class="text-xs font-semibold text-rose-700 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="md:col-span-5 space-y-1.5">
                            <label for="lookup_email" class="block text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                Email Pemesan <span aria-hidden="true" class="text-rose-600">*</span>
                            </label>
                            <input type="email"
                                   id="lookup_email"
                                   name="email"
                                   value="{{ $prefillEmail }}"
                                   required
                                   maxlength="255"
                                   autocomplete="email"
                                   autocorrect="off"
                                   autocapitalize="none"
                                   spellcheck="false"
                                   enterkeyhint="done"
                                   aria-describedby="lookup-email-hint @error('email') lookup-email-error @enderror"
                                   @error('email') aria-invalid="true" @enderror
                                   placeholder="nama@email.com"
                                   class="w-full min-h-[48px] px-4 py-2.5 rounded-xl bg-gray-50 dark:bg-gray-800 border border-gray-300 dark:border-gray-700 text-sm text-navy-900 dark:text-white placeholder-gray-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                            <p id="lookup-email-hint" class="text-[11px] text-gray-500 dark:text-gray-400">Cocokkan dengan email yang diisi saat reservasi.</p>
                            @error('email')
                                <p id="lookup-email-error" class="text-xs font-semibold text-rose-700 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="md:col-span-2">
                            <button type="submit"
                                    :disabled="submitting"
                                    class="w-full min-h-[48px] px-5 py-2.5 rounded-full bg-emerald-700 hover:bg-emerald-800 disabled:opacity-60 text-white text-sm font-semibold shadow-sm inline-flex items-center justify-center gap-2 transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                                <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i>
                                <span>Cari</span>
                            </button>
                        </div>
                    </form>
                </search>
            </section>

            <!-- Consistent Skeleton Loaders (Lookup & Manage Booking) -->
            <div id="lookup-skeleton"
                 x-show="lookupLoading"
                 x-cloak
                 role="status"
                 aria-live="polite"
                 aria-label="Memuat hasil pencarian pemesanan"
                 class="space-y-6 print:hidden">
                <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-100 dark:border-gray-800 shadow-sm p-6 sm:p-8 space-y-5">
                    <div class="flex items-center justify-between gap-4">
                        <div class="space-y-2 flex-1">
                            <div class="h-6 w-52 rounded-full bg-gray-200 dark:bg-gray-800 animate-pulse motion-reduce:animate-none"></div>
                            <div class="h-3.5 w-36 rounded-full bg-gray-200 dark:bg-gray-800 animate-pulse motion-reduce:animate-none"></div>
                        </div>
                        <div class="h-8 w-40 rounded-full bg-gray-200 dark:bg-gray-800 animate-pulse motion-reduce:animate-none"></div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        @for($s = 0; $s < 3; $s++)
                            <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-800/70 border border-gray-100 dark:border-gray-800 space-y-2">
                                <div class="h-4 w-32 rounded-full bg-gray-200 dark:bg-gray-700 animate-pulse motion-reduce:animate-none"></div>
                                <div class="h-3 w-24 rounded-full bg-gray-200 dark:bg-gray-700 animate-pulse motion-reduce:animate-none"></div>
                            </div>
                        @endfor
                    </div>
                </div>
            </div>

            <div id="manage-booking-skeleton"
                 x-show="manageLoading"
                 x-cloak
                 role="status"
                 aria-live="polite"
                 aria-label="Memperbarui status pemesanan dan e-voucher"
                 class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-100 dark:border-gray-800 shadow-sm overflow-hidden print:hidden">
                <div class="px-6 py-5 bg-navy-900/90 flex items-center justify-between">
                    <div class="space-y-2">
                        <div class="h-3 w-36 rounded-full bg-white/20 animate-pulse motion-reduce:animate-none"></div>
                        <div class="h-7 w-48 rounded-full bg-white/25 animate-pulse motion-reduce:animate-none"></div>
                    </div>
                    <div class="h-9 w-28 rounded-full bg-white/15 animate-pulse motion-reduce:animate-none"></div>
                </div>
                <div class="p-6 sm:p-8 space-y-4">
                    <div class="h-5 w-1/2 rounded-full bg-gray-200 dark:bg-gray-800 animate-pulse motion-reduce:animate-none"></div>
                    <div class="h-24 w-full rounded-2xl bg-gray-200 dark:bg-gray-800 animate-pulse motion-reduce:animate-none"></div>
                </div>
            </div>

            @if($booking)
                @php
                    $status = $booking->payment_status;
                    $statusBadge = match ($status) {
                        'paid'      => ['Terbayar & Terkonfirmasi', 'bg-emerald-50 dark:bg-emerald-950/70 text-emerald-800 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800', 'fa-circle-check'],
                        'cancelled' => ['Dibatalkan (Refund Diproses)', 'bg-rose-50 dark:bg-rose-950/60 text-rose-800 dark:text-rose-300 border-rose-200 dark:border-rose-800', 'fa-ban'],
                        'expired'   => ['Kedaluwarsa', 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700', 'fa-clock'],
                        default     => ['Menunggu Pembayaran', 'bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border-amber-200 dark:border-amber-800', 'fa-hourglass-half'],
                    };
                    $subtotal = (int) $booking->subtotal;
                    $tax = (int) ($booking->tax ?: round($subtotal * 0.11));
                    $total = (int) ($booking->total_price ?: ($subtotal + $tax));
                @endphp

                <!-- Timeline Status Card (hidden on print) -->
                <section aria-labelledby="timeline-heading" class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-100 dark:border-gray-800 shadow-sm p-6 sm:p-8 print:hidden">
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
                        <div>
                            <h2 id="timeline-heading" class="font-serif text-2xl text-navy-900 dark:text-white">Timeline Status Pesanan</h2>
                            <p class="text-xs text-gray-600 dark:text-gray-400 mt-0.5">Diperbarui {{ optional($booking->updated_at)->diffForHumans() ?? 'baru saja' }}</p>
                        </div>
                        <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full border text-xs font-semibold {{ $statusBadge[1] }}">
                            <i class="fa-solid {{ $statusBadge[2] }}" aria-hidden="true"></i>
                            <span>{{ $statusBadge[0] }}</span>
                        </span>
                    </div>

                    <ol class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <li class="p-4 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800">
                            <div class="flex items-center gap-2 text-xs font-bold text-emerald-800 dark:text-emerald-300 mb-1">
                                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                <span>1. Reservasi Dibuat</span>
                            </div>
                            <p class="text-xs text-gray-600 dark:text-gray-400">{{ optional($booking->created_at)->format('d M Y H:i') }} WIB</p>
                        </li>
                        <li class="p-4 rounded-2xl border {{ $status === 'paid' || $status === 'cancelled' ? 'bg-emerald-50/70 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800' : 'bg-amber-50/70 dark:bg-amber-950/30 border-amber-200 dark:border-amber-800' }}">
                            <div class="flex items-center gap-2 text-xs font-bold {{ $status === 'paid' || $status === 'cancelled' ? 'text-emerald-800 dark:text-emerald-300' : 'text-amber-800 dark:text-amber-300' }} mb-1">
                                <i class="fa-solid {{ $status === 'paid' || $status === 'cancelled' ? 'fa-circle-check' : 'fa-clock' }}" aria-hidden="true"></i>
                                <span>2. Pembayaran ({{ strtoupper($booking->payment_method ?: 'PENDING') }})</span>
                            </div>
                            <p class="text-xs text-gray-600 dark:text-gray-400">
                                {{ $status === 'pending' ? 'Menunggu penyelesaian pembayaran' : 'Diverifikasi sistem pembayaran' }}
                            </p>
                        </li>
                        <li class="p-4 rounded-2xl border {{ $status === 'cancelled' ? 'bg-rose-50/80 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800' : ($status === 'paid' ? 'bg-emerald-50/70 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800' : 'bg-gray-50 dark:bg-gray-800/70 border-gray-200 dark:border-gray-700') }}">
                            <div class="flex items-center gap-2 text-xs font-bold {{ $status === 'cancelled' ? 'text-rose-800 dark:text-rose-300' : ($status === 'paid' ? 'text-emerald-800 dark:text-emerald-300' : 'text-gray-700 dark:text-gray-300') }} mb-1">
                                <i class="fa-solid {{ $status === 'cancelled' ? 'fa-ban' : ($status === 'paid' ? 'fa-key' : 'fa-hourglass') }}" aria-hidden="true"></i>
                                <span>3. {{ $status === 'cancelled' ? 'Dibatalkan & Refund' : ($status === 'paid' ? 'Voucher Aktif (Check-in)' : 'Menunggu Konfirmasi') }}</span>
                            </div>
                            <p class="text-xs text-gray-600 dark:text-gray-400">
                                Check-in {{ optional($booking->checkin_date)->format('d M Y') }} ({{ $booking->checkin_time ?? '14:00 WIB' }})
                            </p>
                        </li>
                    </ol>
                </section>

                <!-- Printable E-Voucher & Manage Booking Card -->
                <section aria-labelledby="voucher-heading" class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-100 dark:border-gray-800 shadow-sm overflow-hidden print:shadow-none print:border-gray-400 print:text-black">
                    <div class="bg-navy-900 print:bg-gray-100 text-white print:text-black px-6 py-5 sm:px-8 flex flex-wrap items-center justify-between gap-4 border-b print:border-gray-300 border-transparent">
                        <div>
                            <span class="text-[11px] uppercase tracking-widest text-emerald-300 print:text-emerald-800 font-semibold block">E-Voucher Menginap Roomify</span>
                            <h2 id="voucher-heading" class="font-mono text-2xl sm:text-3xl font-bold tracking-wider text-white print:text-black mt-0.5">
                                {{ $booking->booking_code }}
                            </h2>
                        </div>
                        <button type="button"
                                onclick="window.print()"
                                class="print:hidden inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white/15 hover:bg-white/25 text-white text-xs font-semibold border border-white/20 transition-colors focus-visible:outline-2 focus-visible:outline-white">
                            <i class="fa-solid fa-print" aria-hidden="true"></i>
                            <span>Cetak Voucher</span>
                        </button>
                    </div>

                    <div class="p-6 sm:p-8 space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="space-y-2">
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Properti &amp; Kamar</span>
                                <h3 class="font-serif text-2xl text-navy-900 dark:text-white">{{ $booking->hotel_name }}</h3>
                                <p class="text-sm text-gray-700 dark:text-gray-300">
                                    Kamar: <strong>{{ $booking->room_type }}</strong> &bull; {{ $booking->guests }} Tamu &bull; {{ $booking->nights }} Malam
                                </p>
                                <p class="text-xs text-gray-600 dark:text-gray-400">
                                    Check-in: <strong class="text-navy-900 dark:text-white">{{ optional($booking->checkin_date)->format('d M Y') }} ({{ $booking->checkin_time ?? '14:00 WIB' }})</strong><br>
                                    Check-out: <strong class="text-navy-900 dark:text-white">{{ optional($booking->checkout_date)->format('d M Y') }} ({{ $booking->checkout_time ?? '12:00 WIB' }})</strong>
                                </p>
                            </div>

                            <div class="space-y-2">
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Data Tamu</span>
                                <p class="text-sm font-bold text-navy-900 dark:text-white">{{ $booking->guest_name }}</p>
                                <p class="text-xs text-gray-600 dark:text-gray-400">{{ $booking->guest_email }} &bull; {{ $booking->guest_phone }}</p>
                                <p class="text-xs text-gray-600 dark:text-gray-400">
                                    Identitas: Kartu KTP/NIK asli ditunjukkan langsung saat check-in di resepsionis.
                                </p>
                            </div>
                        </div>

                        <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-800/80 border border-gray-100 dark:border-gray-800 space-y-2 text-sm">
                            <div class="flex justify-between text-gray-600 dark:text-gray-400">
                                <span>Subtotal Kamar ({{ $booking->nights }} malam)</span>
                                <span class="tabular-nums">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between text-gray-600 dark:text-gray-400">
                                <span>Pajak &amp; Layanan (11%)</span>
                                <span class="tabular-nums">Rp {{ number_format($tax, 0, ',', '.') }}</span>
                            </div>
                            <div class="pt-2 border-t border-gray-200 dark:border-gray-700 flex justify-between font-bold text-base text-navy-900 dark:text-white">
                                <span>Total</span>
                                <span class="text-emerald-700 dark:text-emerald-400 tabular-nums">Rp {{ number_format($total, 0, ',', '.') }}</span>
                            </div>
                        </div>

                        @if($booking->payments && $booking->payments->isNotEmpty())
                            <div>
                                <h3 class="text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-2">Riwayat Transaksi Pembayaran</h3>
                                <div class="space-y-2">
                                    @foreach($booking->payments as $pay)
                                        <div class="p-3 rounded-xl border border-gray-100 dark:border-gray-800 bg-gray-50/70 dark:bg-gray-800/40 flex flex-wrap items-center justify-between gap-2 text-xs">
                                            <span class="font-mono font-semibold text-navy-900 dark:text-white">{{ $pay->reference }}</span>
                                            <span class="text-gray-600 dark:text-gray-300">{{ strtoupper($pay->method) }} &bull; Rp {{ number_format((int) $pay->amount, 0, ',', '.') }}</span>
                                            <span class="px-2.5 py-0.5 rounded-full font-semibold {{ $pay->status === 'success' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300' : ($pay->status === 'refunded' ? 'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300') }}">
                                                {{ strtoupper($pay->status) }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <!-- Cancellation Policy & Action (A5 Hook) -->
                        <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4 print:hidden">
                            <p class="text-xs text-gray-600 dark:text-gray-400 max-w-xl">
                                <strong class="text-navy-900 dark:text-white">Kebijakan Pembatalan:</strong> {{ $cancelReason }}
                                <a href="{{ url('/refund-policy') }}" class="text-emerald-700 dark:text-emerald-400 hover:underline font-semibold ml-1">Lihat Kebijakan Refund</a>
                            </p>

                            @if($canCancel && Route::has('booking.cancel'))
                                <button type="button"
                                        onclick="document.getElementById('cancel-confirm-dialog')?.showModal()"
                                        class="px-5 py-2.5 rounded-full bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shadow-sm transition-colors focus-visible:outline-2 focus-visible:outline-rose-600 shrink-0">
                                    Batalkan Pemesanan
                                </button>
                            @endif
                        </div>

                        <!-- Print-only Footer Verification Stamp -->
                        <div class="hidden print:block pt-4 border-t border-gray-300 text-xs text-gray-700">
                            <p class="font-semibold">Verifikasi Resmi Portal Tamu Roomify Medan &bull; Kode: {{ $booking->booking_code }}</p>
                            <p class="mt-0.5">Harap tunjukkan e-voucher ini beserta kartu e-KTP/NIK asli saat check-in di resepsionis (14:00 WIB).</p>
                        </div>
                    </div>
                </section>

                @if($canCancel && Route::has('booking.cancel'))
                    <dialog id="cancel-confirm-dialog"
                            closedby="any"
                            aria-labelledby="cancel-confirm-title"
                            class="m-auto w-[min(92vw,28rem)] p-0 rounded-2xl bg-white dark:bg-gray-900 text-navy-900 dark:text-gray-100 border border-gray-200 dark:border-gray-800 shadow-2xl overscroll-contain backdrop:overflow-hidden backdrop:overscroll-contain backdrop:bg-navy-950/65 backdrop:backdrop-blur-sm">
                        <div class="p-6 space-y-4">
                            <div class="w-11 h-11 rounded-full bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-800 flex items-center justify-center">
                                <i class="fa-solid fa-triangle-exclamation text-lg" aria-hidden="true"></i>
                            </div>
                            <h1 id="cancel-confirm-title" class="font-serif text-2xl text-navy-900 dark:text-white">
                                Batalkan Pemesanan {{ $booking->booking_code }}?
                            </h1>
                            <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-300 leading-relaxed">
                                Status pemesanan di <strong>{{ $booking->hotel_name }}</strong> akan diubah menjadi <code class="font-mono">cancelled</code> dan simulasi pengembalian dana dicatat sebagai <code class="font-mono">refunded</code>.
                            </p>
                            <div class="flex items-center justify-end gap-2 pt-2">
                                <button type="button"
                                        autofocus
                                        onclick="document.getElementById('cancel-confirm-dialog')?.close()"
                                        class="px-4 py-2 rounded-full border border-gray-200 dark:border-gray-700 text-xs font-semibold text-navy-900 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors focus-visible:outline-2 focus-visible:outline-emerald-600">
                                    Kembali
                                </button>
                                <form action="{{ route('booking.cancel') }}" method="POST" @submit="manageLoading = true">
                                    @csrf
                                    <button type="submit"
                                            :disabled="manageLoading"
                                            class="px-5 py-2 rounded-full bg-rose-600 hover:bg-rose-700 disabled:opacity-60 text-white text-xs font-semibold shadow-sm transition-colors focus-visible:outline-2 focus-visible:outline-rose-600">
                                        Ya, Batalkan Sekarang
                                    </button>
                                </form>
                            </div>
                        </div>
                    </dialog>
                @endif
            @endif
        </div>
    </div>
</x-app-layout>
