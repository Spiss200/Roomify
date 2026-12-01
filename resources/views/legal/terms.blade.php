<x-app-layout>
    <x-slot name="title">Syarat &amp; Ketentuan Layanan — Roomify Medan</x-slot>
    <x-slot name="description">Syarat dan ketentuan pemesanan Roomify Medan mencakup status simulasi pembayaran, kewajiban e-KTP saat check-in, kebijakan pembatalan H-1, dan aturan pengguna.</x-slot>

    <div class="bg-gray-50 dark:bg-gray-950 min-h-screen">
        <!-- Editorial Header -->
        <section aria-labelledby="terms-title" class="relative overflow-hidden bg-navy-900 text-white border-b border-gray-800">
            <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-br from-navy-950 via-navy-900 to-emerald-950/85"></div>
            <div class="relative max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
                <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-gray-300 mb-5">
                    <a href="{{ route('home') }}" class="hover:text-emerald-300 transition-colors focus-visible:outline-2 focus-visible:outline-emerald-400 rounded">Beranda</a>
                    <i class="fa-solid fa-chevron-right text-[9px] text-gray-500" aria-hidden="true"></i>
                    <span class="font-semibold text-white">Syarat &amp; Ketentuan</span>
                </nav>

                <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-emerald-500/15 border border-emerald-400/30 text-emerald-300 text-xs font-semibold uppercase tracking-widest mb-4">
                    <i class="fa-solid fa-file-contract text-[11px]" aria-hidden="true"></i>
                    <span>Ketentuan Reservasi Tamu</span>
                </span>

                <h1 id="terms-title" class="font-serif text-3xl sm:text-5xl font-normal tracking-tight text-white text-balance">
                    Syarat &amp; <span class="italic text-emerald-400">Ketentuan</span> Layanan
                </h1>

                <p class="text-sm sm:text-base text-gray-300 leading-relaxed mt-3 max-w-[65ch] text-pretty">
                    Berlaku efektif 1 Desember 2026. Dengan mencentang kotak persetujuan pada halaman checkout Roomify Medan, Anda menyetujui ketentuan di bawah ini.
                </p>
            </div>
        </section>

        <!-- Reading Container -->
        <article class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 space-y-8">
            <div class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-100 dark:border-gray-800 shadow-sm p-6 sm:p-10 space-y-8 text-sm sm:text-base text-gray-700 dark:text-gray-300 leading-relaxed">

                <section aria-labelledby="t-sim" class="space-y-3 max-w-[68ch]">
                    <h2 id="t-sim" class="font-serif text-2xl text-navy-900 dark:text-white text-balance">1. Status Simulasi Pembayaran</h2>
                    <p class="text-pretty">
                        Seluruh metode pembayaran yang tersedia di checkout (Transfer Bank BCA/Mandiri/BNI, Virtual Account, GoPay/QRIS, dan OVO) beroperasi dalam <strong>mode simulasi pembayaran</strong> melalui prosedur basis data <code class="font-mono text-xs bg-gray-100 dark:bg-gray-800 px-1.5 py-0.5 rounded">sp_proses_pembayaran</code>. Tidak ada pendebitan dana atau tagihan kartu kredit sungguhan pada platform demonstrasi ini, meskipun setiap pesanan mencatat jejak invoice, status lunas, dan baris pembayaran lengkap beserta pajak 11%.
                    </p>
                </section>

                <section aria-labelledby="t-checkin" class="space-y-3 max-w-[68ch] pt-6 border-t border-gray-100 dark:border-gray-800">
                    <h2 id="t-checkin" class="font-serif text-2xl text-navy-900 dark:text-white text-balance">2. Aturan Check-in, Check-out &amp; Identitas e-KTP</h2>
                    <ul class="list-disc pl-5 space-y-2 text-pretty">
                        <li><strong>Waktu Check-in &amp; Check-out:</strong> Waktu check-in standar dimulai pukul <strong>14:00 WIB</strong> pada tanggal kedatangan, dan check-out paling lambat pukul <strong>12:00 WIB</strong> pada tanggal kepulangan.</li>
                        <li><strong>Wajib KTP Saat Check-in:</strong> Pengisian NIK di formulir pemesanan online bersifat opsional, namun tamu <strong>wajib menunjukkan kartu e-KTP/NIK asli</strong> (atau paspor yang berlaku) serta kode booking (<code class="font-mono text-xs bg-gray-100 dark:bg-gray-800 px-1.5 py-0.5 rounded">RMF-...</code>) langsung di meja resepsionis hotel saat tiba.</li>
                        <li><strong>Tahanan Kamar 15 Menit:</strong> Selama proses pengisian checkout, sistem menampilkan hitungan mundur tahanan kamar 15 menit yang selaras dengan jadwal pembersihan otomatis <code class="font-mono text-xs bg-gray-100 dark:bg-gray-800 px-1.5 py-0.5 rounded">evt_expire_unpaid</code> untuk mencegah penahanan inventori kamar tanpa pembayaran.</li>
                    </ul>
                </section>

                <section aria-labelledby="t-cancel" class="space-y-3 max-w-[68ch] pt-6 border-t border-gray-100 dark:border-gray-800">
                    <h2 id="t-cancel" class="font-serif text-2xl text-navy-900 dark:text-white text-balance">3. Kebijakan Pembatalan &amp; Perubahan</h2>
                    <p class="text-pretty">
                        Pembatalan mandiri melalui halaman <a href="{{ route('booking.lookup') }}" class="text-emerald-700 dark:text-emerald-400 font-semibold hover:underline">Cek Pemesanan</a> hanya diizinkan apabila waktu check-in masih lebih dari <strong>24 jam ke depan (H-1)</strong>. Rincian lengkap mekanisme pengembalian dana tercantum pada halaman <a href="{{ url('/refund-policy') }}" class="text-emerald-700 dark:text-emerald-400 font-semibold hover:underline">Kebijakan Refund</a>.
                    </p>
                </section>

                <section aria-labelledby="t-obligations" class="space-y-3 max-w-[68ch] pt-6 border-t border-gray-100 dark:border-gray-800">
                    <h2 id="t-obligations" class="font-serif text-2xl text-navy-900 dark:text-white text-balance">4. Kewajiban Pengguna</h2>
                    <ul class="list-disc pl-5 space-y-2 text-pretty">
                        <li>Menyediakan alamat email yang benar dan aktif untuk penerimaan e-voucher konfirmasi dan akses lookup/klaim pemesanan ke akun terdaftar.</li>
                        <li>Tidak melakukan spam request atau percobaan brute-force terhadap portal pencarian pemesanan (dibatasi 5 permintaan per menit per pengguna/IP).</li>
                        <li>Ulasan tamu hanya dapat dikirimkan oleh pemilik akun yang telah menyelesaikan masa menginap (<code class="font-mono text-xs bg-gray-100 dark:bg-gray-800 px-1.5 py-0.5 rounded">paid</code> &amp; tanggal check-out telah berlalu), maksimal 1 ulasan per booking.</li>
                    </ul>
                </section>

                <nav aria-label="Tautan dokumen legal lainnya" class="pt-6 border-t border-gray-100 dark:border-gray-800 flex flex-wrap items-center gap-3 text-xs font-semibold">
                    <a href="{{ url('/privacy-policy') }}" class="px-4 py-2 rounded-full bg-gray-100 dark:bg-gray-800 text-navy-900 dark:text-gray-200 hover:bg-emerald-50 dark:hover:bg-emerald-950/60 hover:text-emerald-800 transition-colors">
                        &larr; Kebijakan Privasi
                    </a>
                    <a href="{{ url('/refund-policy') }}" class="px-4 py-2 rounded-full bg-gray-100 dark:bg-gray-800 text-navy-900 dark:text-gray-200 hover:bg-emerald-50 dark:hover:bg-emerald-950/60 hover:text-emerald-800 transition-colors">
                        Kebijakan Refund &rarr;
                    </a>
                </nav>
            </div>
        </article>
    </div>
</x-app-layout>
