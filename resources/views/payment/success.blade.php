<x-app-layout nav-active="search">
    <x-slot name="title">Pembayaran Berhasil ({{ $invoice ?? 'E-Voucher' }}) — Roomify Medan</x-slot>
    <x-slot name="description">Pembayaran reservasi hotel Anda di Roomify Medan telah berhasil diverifikasi. Akses e-voucher, kode booking, atau buat akun untuk menyimpan pesanan ini.</x-slot>

    @php
        $bookingCode = $invoice ?? ($booking['booking_code'] ?? 'RMF-XXXXXXXX');
        $nights = (int) ($booking['nights'] ?? 1);
        $price = (int) ($booking['price_per_night'] ?? $booking['room_price'] ?? 0);
        $sub = (int) ($booking['subtotal'] ?? ($price * $nights));
        $taxAmt = isset($tax) ? (int) $tax : (int) round($sub * 0.11);
        $tot = isset($total) ? (int) $total : ($sub + $taxAmt);
        $methods = [
            'bca'     => 'Transfer Bank BCA',
            'mandiri' => 'Transfer Bank Mandiri',
            'bni'     => 'Transfer Bank BNI',
            'va'      => 'Virtual Account',
            'gopay'   => 'GoPay / QRIS',
            'ovo'     => 'OVO SmartPay',
        ];
        $methodLabel = $methods[$payment_method ?? ''] ?? strtoupper((string) ($payment_method ?? 'Transfer Bank'));
        $guestEmail = $booking['email'] ?? ($booking['guest_email'] ?? '');
        $guestName = $booking['name'] ?? ($booking['guest_name'] ?? 'Tamu Roomify');
        $noKtp = $booking['no_ktp'] ?? null;
    @endphp

    <div x-data="{
            copied: false,
            toastMsg: '',
            copyCode(code) {
                const text = String(code || '');
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).catch(() => {});
                } else {
                    const input = document.createElement('input');
                    input.value = text;
                    document.body.appendChild(input);
                    input.select();
                    document.execCommand('copy');
                    document.body.removeChild(input);
                }
                this.copied = true;
                this.toastMsg = 'Kode booking ' + text + ' disalin ke clipboard.';
                setTimeout(() => { this.copied = false; }, 2500);
            }
        }"
        class="bg-gray-50 dark:bg-gray-950 min-h-screen py-10 sm:py-14 px-4 sm:px-6 lg:px-8 print:bg-white print:py-0 print:px-0">

        <!-- Centralized Polite Live Region -->
        <div role="status" aria-live="polite" aria-atomic="true" class="sr-only" x-text="toastMsg"></div>

        <div class="max-w-3xl mx-auto space-y-6">

            <!-- Primary Success Card -->
            <section aria-labelledby="success-heading"
                     class="bg-white dark:bg-gray-900 rounded-3xl shadow-sm border border-gray-100 dark:border-gray-800 overflow-hidden print:shadow-none print:border-gray-300">

                <!-- Editorial Header -->
                <div class="relative overflow-hidden bg-navy-900 print:bg-gray-100 text-white print:text-black px-6 sm:px-10 py-10 text-center border-b border-gray-800 print:border-gray-300">
                    <div aria-hidden="true" class="print:hidden absolute inset-0 bg-gradient-to-br from-navy-950 via-navy-900 to-emerald-950/90"></div>
                    <div class="relative space-y-3">
                        <div class="w-16 h-16 mx-auto rounded-full bg-emerald-500/20 print:bg-emerald-100 border border-emerald-400/40 print:border-emerald-400 text-emerald-300 print:text-emerald-700 flex items-center justify-center">
                            <i class="fa-solid fa-circle-check text-3xl" aria-hidden="true"></i>
                        </div>

                        <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full bg-emerald-500/15 print:bg-emerald-50 border border-emerald-400/30 text-emerald-300 print:text-emerald-800 text-xs font-semibold uppercase tracking-widest">
                            Reservasi Terverifikasi Otomatis
                        </span>

                        <h1 id="success-heading" class="font-serif text-3xl sm:text-5xl font-normal text-white print:text-black tracking-tight">
                            Pembayaran <span class="italic text-emerald-400 print:text-emerald-700">Berhasil</span>!
                        </h1>

                        <p class="text-sm text-gray-300 print:text-gray-700 max-w-md mx-auto leading-relaxed">
                            Terima kasih telah memilih Roomify Medan. E-Voucher resmi kamar Anda telah diterbitkan dan siap digunakan saat check-in.
                        </p>
                    </div>
                </div>

                <!-- Large Booking Code Strip -->
                <div class="bg-emerald-50/80 dark:bg-emerald-950/40 print:bg-gray-50 border-b border-emerald-100 dark:border-emerald-900/60 print:border-gray-300 px-6 sm:px-8 py-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <span class="text-[11px] text-emerald-800 dark:text-emerald-300 font-semibold uppercase tracking-widest block">
                            Kode Pemesanan &amp; E-Voucher
                        </span>
                        <div class="flex flex-wrap items-center gap-2.5 mt-1">
                            <p id="invoice-text"
                               class="text-2xl sm:text-4xl font-mono font-bold tracking-wider text-navy-900 dark:text-white print:text-black">
                                {{ $bookingCode }}
                            </p>
                            <button type="button"
                                    @click="copyCode(@js($bookingCode))"
                                    aria-label="Salin kode pemesanan {{ $bookingCode }}"
                                    class="print:hidden inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white dark:bg-gray-800 hover:bg-emerald-700 hover:text-white text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-700 text-xs font-semibold transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-emerald-600">
                                <i class="fa-regular fa-copy text-[11px]" aria-hidden="true"></i>
                                <span x-text="copied ? 'Tersalin!' : 'Salin'">Salin</span>
                            </button>
                        </div>
                    </div>

                    <span class="self-start sm:self-center inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-emerald-700 text-white text-xs font-semibold shadow-xs">
                        <i class="fa-solid fa-check" aria-hidden="true"></i>
                        <span>Lunas &amp; Terkonfirmasi</span>
                    </span>
                </div>

                <!-- Email Confirmation Notice -->
                <div class="px-6 sm:px-8 pt-6">
                    <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800/80 flex items-start gap-3">
                        <i class="fa-solid fa-envelope-circle-check text-emerald-700 dark:text-emerald-400 text-lg mt-0.5 shrink-0" aria-hidden="true"></i>
                        <div class="text-xs sm:text-sm text-navy-900 dark:text-gray-200 leading-relaxed">
                            <p class="font-bold">Email konfirmasi &amp; e-voucher telah terkirim</p>
                            <p class="text-xs text-gray-700 dark:text-gray-300 mt-0.5">
                                Salinan e-voucher dikirim ke <strong class="text-navy-900 dark:text-white">{{ $guestEmail ?: 'alamat email pemesan' }}</strong> berisi kode booking dan tautan langsung ke halaman <a href="{{ route('booking.lookup', ['code' => $bookingCode]) }}" class="font-semibold text-emerald-700 dark:text-emerald-400 hover:underline">Cek Pemesanan</a>.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Booking & Payment Details -->
                <div class="p-6 sm:p-8 space-y-6">
                    <h2 class="font-serif text-2xl text-navy-900 dark:text-white flex items-center gap-2">
                        <i class="fa-solid fa-clipboard-list text-emerald-600 dark:text-emerald-400 text-base" aria-hidden="true"></i>
                        <span>Rincian Reservasi Kamar</span>
                    </h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-800/70 border border-gray-100 dark:border-gray-800">
                            <p class="text-[11px] uppercase tracking-wider font-semibold text-gray-500 dark:text-gray-400 mb-1">Hotel Tujuan</p>
                            <p class="font-bold text-navy-900 dark:text-white text-sm sm:text-base">{{ $booking['hotel_name'] ?? '—' }}</p>
                            <p class="text-xs text-emerald-700 dark:text-emerald-400 font-medium mt-0.5">Kota Medan, Sumatera Utara</p>
                        </div>

                        <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-800/70 border border-gray-100 dark:border-gray-800">
                            <p class="text-[11px] uppercase tracking-wider font-semibold text-gray-500 dark:text-gray-400 mb-1">Tipe Kamar &amp; Tamu</p>
                            <p class="font-bold text-navy-900 dark:text-white text-sm sm:text-base">{{ $booking['room_type'] ?? '—' }}</p>
                            <p class="text-xs text-gray-600 dark:text-gray-400 mt-0.5">{{ $nights }} Malam &bull; {{ $booking['guests'] ?? 1 }} Tamu</p>
                        </div>

                        <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-800/70 border border-gray-100 dark:border-gray-800">
                            <p class="text-[11px] uppercase tracking-wider font-semibold text-gray-500 dark:text-gray-400 mb-1">Jadwal Check-in</p>
                            <p class="font-bold text-navy-900 dark:text-white text-sm">
                                @php
                                    try { echo \Carbon\Carbon::parse($booking['checkin'] ?? ($booking['checkin_date'] ?? ''))->isoFormat('D MMMM YYYY'); } catch (\Exception $e) { echo e($booking['checkin'] ?? '—'); }
                                @endphp
                            </p>
                            <span class="inline-block text-[11px] font-semibold text-emerald-800 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/70 px-2.5 py-0.5 rounded-full mt-1">
                                Mulai pukul {{ $booking['checkin_time'] ?? '14:00 WIB' }}
                            </span>
                        </div>

                        <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-800/70 border border-gray-100 dark:border-gray-800">
                            <p class="text-[11px] uppercase tracking-wider font-semibold text-gray-500 dark:text-gray-400 mb-1">Jadwal Check-out</p>
                            <p class="font-bold text-navy-900 dark:text-white text-sm">
                                @php
                                    try { echo \Carbon\Carbon::parse($booking['checkout'] ?? ($booking['checkout_date'] ?? ''))->isoFormat('D MMMM YYYY'); } catch (\Exception $e) { echo e($booking['checkout'] ?? '—'); }
                                @endphp
                            </p>
                            <span class="inline-block text-[11px] font-semibold text-navy-800 dark:text-gray-200 bg-gray-200/80 dark:bg-gray-700 px-2.5 py-0.5 rounded-full mt-1">
                                Maksimal pukul {{ $booking['checkout_time'] ?? '12:00 WIB' }}
                            </span>
                        </div>

                        <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-800/70 border border-gray-100 dark:border-gray-800">
                            <p class="text-[11px] uppercase tracking-wider font-semibold text-gray-500 dark:text-gray-400 mb-1">Nama Pemesan</p>
                            <p class="font-bold text-navy-900 dark:text-white text-sm">{{ $guestName }}</p>
                            <p class="text-xs text-gray-600 dark:text-gray-400 mt-0.5">{{ $guestEmail ?: '—' }}</p>
                        </div>

                        <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-800/70 border border-gray-100 dark:border-gray-800">
                            <p class="text-[11px] uppercase tracking-wider font-semibold text-gray-500 dark:text-gray-400 mb-1">Identitas Check-in</p>
                            @if(!empty($noKtp))
                                <p class="font-mono text-xs font-bold text-navy-900 dark:text-white tracking-wider">
                                    {{ substr($noKtp, 0, 6) . '******' . substr($noKtp, -4) }}
                                </p>
                                <span class="inline-flex items-center gap-1 text-[11px] text-emerald-700 dark:text-emerald-400 font-semibold mt-1">
                                    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Terenkripsi (bawa e-KTP asli)
                                </span>
                            @else
                                <p class="text-xs font-semibold text-navy-900 dark:text-white">Tunjukkan e-KTP / Paspor asli</p>
                                <span class="text-[11px] text-gray-600 dark:text-gray-400 block mt-0.5">Verifikasi langsung di resepsionis saat tiba.</span>
                            @endif
                        </div>
                    </div>

                    <!-- Payment Breakdown (Subtotal + 11% Tax + Total) -->
                    <div class="p-5 rounded-2xl bg-gray-50 dark:bg-gray-800/80 border border-gray-100 dark:border-gray-800 space-y-2.5 text-xs sm:text-sm">
                        <h3 class="font-serif text-lg text-navy-900 dark:text-white flex items-center gap-2 mb-2">
                            <i class="fa-solid fa-receipt text-emerald-600 dark:text-emerald-400 text-sm" aria-hidden="true"></i>
                            <span>Rincian Pembayaran Lunas</span>
                        </h3>
                        <div class="flex justify-between text-gray-600 dark:text-gray-400">
                            <span>Metode Pembayaran</span>
                            <span class="font-semibold text-navy-900 dark:text-white">{{ $methodLabel }}</span>
                        </div>
                        <div class="flex justify-between text-gray-600 dark:text-gray-400">
                            <span>Kamar ({{ $nights }} malam)</span>
                            <span class="font-semibold text-navy-900 dark:text-white tabular-nums">Rp {{ number_format($sub, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between text-gray-600 dark:text-gray-400">
                            <span>Pajak &amp; Layanan (11%)</span>
                            <span class="font-semibold text-navy-900 dark:text-white tabular-nums">Rp {{ number_format($taxAmt, 0, ',', '.') }}</span>
                        </div>
                        <div class="pt-3 border-t border-gray-200 dark:border-gray-700 flex justify-between items-baseline">
                            <span class="font-bold text-navy-900 dark:text-white">Total Lunas</span>
                            <span class="font-serif text-2xl sm:text-3xl text-emerald-700 dark:text-emerald-400 tabular-nums">
                                Rp {{ number_format($tot, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    <!-- Primary Action CTAs -->
                    <div class="flex flex-col sm:flex-row gap-3 pt-1 print:hidden">
                        <a href="{{ route('booking.lookup', ['code' => $bookingCode]) }}"
                           class="flex-1 inline-flex items-center justify-center gap-2 px-5 py-3 rounded-full bg-emerald-700 hover:bg-emerald-800 text-white text-xs sm:text-sm font-semibold shadow-sm transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                            <i class="fa-solid fa-ticket" aria-hidden="true"></i>
                            <span>Cek &amp; Kelola Pesanan</span>
                        </a>

                        <button type="button"
                                onclick="window.print()"
                                class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 hover:border-emerald-500 text-navy-900 dark:text-gray-100 text-xs sm:text-sm font-semibold transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-emerald-600">
                            <i class="fa-solid fa-print text-emerald-600 dark:text-emerald-400" aria-hidden="true"></i>
                            <span>Cetak E-Voucher</span>
                        </button>

                        <a href="{{ route('search') }}"
                           class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-full bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 text-navy-900 dark:text-gray-200 text-xs sm:text-sm font-semibold transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-emerald-600">
                            <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i>
                            <span>Cari Hotel Lain</span>
                        </a>
                    </div>
                </div>
            </section>

            <!-- Guest Claim Invitation (A6 Hook) or Authenticated Dashboard Link -->
            @guest
                <aside aria-labelledby="claim-cta-heading"
                       class="print:hidden bg-white dark:bg-gray-900 rounded-2xl border border-emerald-200 dark:border-emerald-800/80 shadow-sm p-6 sm:p-8 flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                    <div class="space-y-1.5">
                        <span class="inline-flex items-center gap-1.5 px-3 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/70 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-[11px] font-semibold uppercase tracking-wider">
                            <i class="fa-solid fa-user-check text-[10px]" aria-hidden="true"></i>
                            <span>Simpan Riwayat &amp; Ulasan Verified Stay</span>
                        </span>
                        <h2 id="claim-cta-heading" class="font-serif text-2xl text-navy-900 dark:text-white">
                            Buat akun untuk menyimpan pesanan ini
                        </h2>
                        <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-300 max-w-xl leading-relaxed">
                            Daftar atau masuk menggunakan email <strong class="text-navy-900 dark:text-white">{{ $guestEmail ?: 'yang sama' }}</strong> agar pesanan <code class="font-mono">{{ $bookingCode }}</code> dapat langsung diklaim ke Dashboard Anda dan memenuhi syarat ulasan Verified Stay.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                        <a href="{{ route('register') }}"
                           class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-navy-900 hover:bg-navy-800 dark:bg-emerald-700 dark:hover:bg-emerald-600 text-white text-xs sm:text-sm font-semibold shadow-sm transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-emerald-600">
                            <i class="fa-solid fa-user-plus text-xs" aria-hidden="true"></i>
                            <span>Buat Akun Sekarang</span>
                        </a>
                        <a href="{{ route('login') }}"
                           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full border border-gray-200 dark:border-gray-700 text-navy-900 dark:text-gray-200 hover:border-emerald-500 text-xs font-semibold transition-colors">
                            Masuk
                        </a>
                    </div>
                </aside>
            @else
                <div class="print:hidden text-center">
                    <a href="{{ route('dashboard') }}"
                       class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-navy-900 hover:bg-navy-800 dark:bg-gray-800 dark:hover:bg-gray-700 text-white text-xs sm:text-sm font-semibold shadow-sm transition-colors">
                        <i class="fa-solid fa-gauge-high text-emerald-400" aria-hidden="true"></i>
                        <span>Lihat Semua Pemesanan di Dashboard</span>
                    </a>
                </div>
            @endguest

        </div>
    </div>
</x-app-layout>
