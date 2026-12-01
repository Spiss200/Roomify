<x-app-layout>
    <x-slot name="title">Kebijakan Refund &amp; Pembatalan — Roomify Medan</x-slot>
    <x-slot name="description">Kebijakan pembatalan dan refund penuh H-1 (lebih dari 24 jam sebelum check-in), batas waktu kurang dari 24 jam, serta alur refund simulasi Roomify Medan.</x-slot>

    <div class="bg-gray-50 dark:bg-gray-950 min-h-screen">
        <!-- Editorial Header -->
        <section aria-labelledby="refund-title" class="relative overflow-hidden bg-navy-900 text-white border-b border-gray-800">
            <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-br from-navy-950 via-navy-900 to-emerald-950/85"></div>
            <div class="relative max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
                <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-gray-300 mb-5">
                    <a href="{{ route('home') }}" class="hover:text-emerald-300 transition-colors focus-visible:outline-2 focus-visible:outline-emerald-400 rounded">Beranda</a>
                    <i class="fa-solid fa-chevron-right text-[9px] text-gray-500" aria-hidden="true"></i>
                    <span class="font-semibold text-white">Kebijakan Refund</span>
                </nav>

                <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-emerald-500/15 border border-emerald-400/30 text-emerald-300 text-xs font-semibold uppercase tracking-widest mb-4">
                    <i class="fa-solid fa-rotate-left text-[11px]" aria-hidden="true"></i>
                    <span>Transparansi Pembatalan H-1</span>
                </span>

                <h1 id="refund-title" class="font-serif text-3xl sm:text-5xl font-normal tracking-tight text-white text-balance">
                    Kebijakan <span class="italic text-emerald-400">Refund</span> &amp; Pembatalan
                </h1>

                <p class="text-sm sm:text-base text-gray-300 leading-relaxed mt-3 max-w-[65ch] text-pretty">
                    Aturan pengembalian dana dan pembatalan reservasi hotel di Roomify Medan berbasis waktu check-in secara objektif dan tercatat dalam jejak audit.
                </p>
            </div>
        </section>

        <!-- Reading Container -->
        <article class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 space-y-8">
            <div class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-100 dark:border-gray-800 shadow-sm p-6 sm:p-10 space-y-8 text-sm sm:text-base text-gray-700 dark:text-gray-300 leading-relaxed">

                <!-- At-a-Glance Window Matrix -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="p-5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 space-y-1.5">
                        <span class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-emerald-800 dark:text-emerald-300">
                            <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                            <span>H-1 (&gt; 24 Jam Sebelum Check-in)</span>
                        </span>
                        <h2 class="font-serif text-2xl text-navy-900 dark:text-white">Refund Penuh (100%)</h2>
                        <p class="text-xs sm:text-sm text-gray-700 dark:text-gray-300 text-pretty">
                            Pembatalan mandiri diizinkan hingga lebih dari 24 jam sebelum waktu check-in (<code class="font-mono text-xs">14:00 WIB</code>).
                        </p>
                    </div>

                    <div class="p-5 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 space-y-1.5">
                        <span class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-rose-800 dark:text-rose-300">
                            <i class="fa-solid fa-ban" aria-hidden="true"></i>
                            <span>Kurang dari 24 Jam (&lt; 24 Jam / Hari-H)</span>
                        </span>
                        <h2 class="font-serif text-2xl text-navy-900 dark:text-white">Tidak Dapat Refund</h2>
                        <p class="text-xs sm:text-sm text-gray-700 dark:text-gray-300 text-pretty">
                            Pembatalan dalam rentang kurang dari 24 jam sebelum check-in tidak dapat diproses dan tidak memenuhi syarat refund.
                        </p>
                    </div>
                </div>

                <section aria-labelledby="r-flow" class="space-y-4 max-w-[68ch] pt-4 border-t border-gray-100 dark:border-gray-800">
                    <h2 id="r-flow" class="font-serif text-2xl text-navy-900 dark:text-white text-balance">Alur Pembatalan &amp; Refund Simulasi</h2>
                    <p class="text-pretty">
                        Karena transaksi pembayaran berjalan dalam mode simulasi, pengembalian dana diproses seketika secara transaksional di MariaDB tanpa pemindahan dana riil perbankan:
                    </p>
                    <ol class="list-decimal pl-5 space-y-2.5 text-pretty">
                        <li>Buka halaman publik <a href="{{ route('booking.lookup') }}" class="text-emerald-700 dark:text-emerald-400 font-semibold hover:underline">Cek &amp; Kelola Pemesanan</a> (<code class="font-mono text-xs">/booking/cari</code>).</li>
                        <li>Masukkan <strong>Kode Booking</strong> (<code class="font-mono text-xs">RMF-...</code>) dan <strong>Email Pemesan</strong> yang dicocokkan lewat hash SHA-256.</li>
                        <li>Apabila pesanan masih memenuhi aturan <code class="font-mono text-xs">check_in &gt; now() + 24 jam</code> dan belum dibatalkan, tombol <strong>Batalkan Pemesanan</strong> akan aktif.</li>
                        <li>Setelah konfirmasi pada dialog, status booking berubah menjadi <code class="font-mono text-xs">cancelled</code>, tabel <code class="font-mono text-xs">payments</code> mencatat baris berstatus <code class="font-mono text-xs">refunded</code>, dan trigger basis data merekam perubahan tersebut ke <code class="font-mono text-xs">audit_log</code>.</li>
                    </ol>
                </section>

                <nav aria-label="Tautan dokumen legal lainnya" class="pt-6 border-t border-gray-100 dark:border-gray-800 flex flex-wrap items-center gap-3 text-xs font-semibold">
                    <a href="{{ url('/privacy-policy') }}" class="px-4 py-2 rounded-full bg-gray-100 dark:bg-gray-800 text-navy-900 dark:text-gray-200 hover:bg-emerald-50 dark:hover:bg-emerald-950/60 hover:text-emerald-800 transition-colors">
                        &larr; Kebijakan Privasi
                    </a>
                    <a href="{{ url('/terms-of-service') }}" class="px-4 py-2 rounded-full bg-gray-100 dark:bg-gray-800 text-navy-900 dark:text-gray-200 hover:bg-emerald-50 dark:hover:bg-emerald-950/60 hover:text-emerald-800 transition-colors">
                        Syarat &amp; Ketentuan
                    </a>
                    <a href="{{ route('booking.lookup') }}" class="ml-auto px-5 py-2 rounded-full bg-emerald-700 hover:bg-emerald-800 text-white transition-colors">
                        Buka Halaman Cek Pemesanan &rarr;
                    </a>
                </nav>
            </div>
        </article>
    </div>
</x-app-layout>
