<x-app-layout>
    <x-slot name="title">Kebijakan Privasi &amp; Perlindungan Data Pribadi — Roomify Medan</x-slot>
    <x-slot name="description">Kebijakan privasi Roomify Medan mengenai pengumpulan data tamu, enkripsi NIK e-KTP opsional, retensi backup 7 hari, serta hak penghapusan/anonimisasi (PDP).</x-slot>

    <div class="bg-gray-50 dark:bg-gray-950 min-h-screen">
        <!-- Editorial Header -->
        <section aria-labelledby="privacy-title" class="relative overflow-hidden bg-navy-900 text-white border-b border-gray-800">
            <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-br from-navy-950 via-navy-900 to-emerald-950/85"></div>
            <div class="relative max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
                <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-gray-300 mb-5">
                    <a href="{{ route('home') }}" class="hover:text-emerald-300 transition-colors focus-visible:outline-2 focus-visible:outline-emerald-400 rounded">Beranda</a>
                    <i class="fa-solid fa-chevron-right text-[9px] text-gray-500" aria-hidden="true"></i>
                    <span class="font-semibold text-white">Kebijakan Privasi</span>
                </nav>

                <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-emerald-500/15 border border-emerald-400/30 text-emerald-300 text-xs font-semibold uppercase tracking-widest mb-4">
                    <i class="fa-solid fa-shield-halved text-[11px]" aria-hidden="true"></i>
                    <span>Kepatuhan PDP &bull; Perlindungan Data</span>
                </span>

                <h1 id="privacy-title" class="font-serif text-3xl sm:text-5xl font-normal tracking-tight text-white text-balance">
                    Kebijakan <span class="italic text-emerald-400">Privasi</span> Roomify
                </h1>

                <p class="text-sm sm:text-base text-gray-300 leading-relaxed mt-3 max-w-[65ch] text-pretty">
                    Pembaruan terakhir: 1 Desember 2026. Dokumen ini menjelaskan bagaimana Roomify Medan mengumpulkan, melindungi, menyimpan, dan memproses data pribadi tamu serta hak Anda sebagai subjek data.
                </p>
            </div>
        </section>

        <!-- Reading Container -->
        <article class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 space-y-8">
            <div class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-100 dark:border-gray-800 shadow-sm p-6 sm:p-10 space-y-8 text-sm sm:text-base text-gray-700 dark:text-gray-300 leading-relaxed">

                <section aria-labelledby="p-data" class="space-y-3 max-w-[68ch]">
                    <h2 id="p-data" class="font-serif text-2xl text-navy-900 dark:text-white text-balance">1. Jenis Data Pribadi yang Dikumpulkan</h2>
                    <p class="text-pretty">Kami menerapkan prinsip minimisasi data sehingga hanya memproses data yang relevan dengan layanan reservasi:</p>
                    <ul class="list-disc pl-5 space-y-2 text-pretty">
                        <li><strong>Data Identitas Kontak:</strong> Nama lengkap pemesan, alamat email aktif, dan nomor telepon/WhatsApp.</li>
                        <li><strong>Data Identitas Kependudukan (Opsional saat Checkout):</strong> Nomor Induk Kependudukan (NIK e-KTP) bersifat opsional saat mengisi formulir pemesanan online dan dapat langsung ditunjukkan secara fisik kepada resepsionis saat check-in. Jika diisi saat checkout, NIK disimpan terenkripsi menggunakan cast <code class="font-mono text-xs bg-gray-100 dark:bg-gray-800 px-1.5 py-0.5 rounded">encrypted</code> dan tidak pernah diekspos ke view publik (<code class="font-mono text-xs bg-gray-100 dark:bg-gray-800 px-1.5 py-0.5 rounded">v_booking_public</code>).</li>
                        <li><strong>Token Verifikasi Lookup:</strong> Nilai hash satu arah <code class="font-mono text-xs bg-gray-100 dark:bg-gray-800 px-1.5 py-0.5 rounded">SHA-256(lowercase(email))</code> (<code class="font-mono text-xs bg-gray-100 dark:bg-gray-800 px-1.5 py-0.5 rounded">email_hash</code>) untuk pencocokan pencarian pesanan tamu tanpa membuka data sensitif di URL.</li>
                        <li><strong>Data Transaksi &amp; Audit:</strong> Kode pemesanan (<code class="font-mono text-xs bg-gray-100 dark:bg-gray-800 px-1.5 py-0.5 rounded">booking_code</code>), tipe kamar, tanggal menginap, rincian tarif/pajak, status pembayaran/refund simulasi, serta jejak audit terpartisi.</li>
                    </ul>
                </section>

                <section aria-labelledby="p-purpose" class="space-y-3 max-w-[68ch] pt-6 border-t border-gray-100 dark:border-gray-800">
                    <h2 id="p-purpose" class="font-serif text-2xl text-navy-900 dark:text-white text-balance">2. Tujuan Pemrosesan &amp; Dasar Hukum</h2>
                    <ul class="list-disc pl-5 space-y-2 text-pretty">
                        <li><strong>Pelaksanaan Perjanjian Layanan:</strong> Memproses reservasi kamar, menerbitkan e-voucher, mengirim email konfirmasi, dan memfasilitasi verifikasi check-in atau pembatalan melalui portal tamu.</li>
                        <li><strong>Persetujuan Eksplisit (Consent):</strong> Persetujuan aktif pada formulir checkout sebelum penyimpanan transaksi tamu serta klaim riwayat ke akun terdaftar.</li>
                        <li><strong>Kepatuhan Hukum (UU PDP No. 27 Tahun 2022):</strong> Pemrosesan dilakukan secara terbatas, transparan, sah, dan dilindungi kontrol akses basis data berprinsip <em>least-privilege</em> (<code class="font-mono text-xs bg-gray-100 dark:bg-gray-800 px-1.5 py-0.5 rounded">roomify_app</code>).</li>
                    </ul>
                </section>

                <section aria-labelledby="p-retention" class="space-y-3 max-w-[68ch] pt-6 border-t border-gray-100 dark:border-gray-800">
                    <h2 id="p-retention" class="font-serif text-2xl text-navy-900 dark:text-white text-balance">3. Kebijakan Retensi &amp; Keamanan Backup</h2>
                    <p class="text-pretty">
                        Data reservasi aktif disimpan selama periode pemenuhan masa inap, pelaporan transaksi internal, dan keperluan akuntabilitas audit. Salinan cadangan basis data (<strong>dump backup</strong>) memiliki masa <strong>retensi maksimal 7 hari</strong> sebelum otomatis dirotasi/dihapus dari media penyimpanan cadangan. Data uji/seed disamarkan melalui anonimisasi sebelum pemakaian.
                    </p>
                </section>

                <section aria-labelledby="p-rights" class="space-y-3 max-w-[68ch] pt-6 border-t border-gray-100 dark:border-gray-800">
                    <h2 id="p-rights" class="font-serif text-2xl text-navy-900 dark:text-white text-balance">4. Hak Subjek Data &amp; Prosedur Purge PDP</h2>
                    <p class="text-pretty">Sesuai prinsip Perlindungan Data Pribadi (PDP), setiap tamu berhak untuk:</p>
                    <ul class="list-disc pl-5 space-y-2 text-pretty">
                        <li>Memeriksa ringkasan status pemesanan melalui halaman <a href="{{ route('booking.lookup') }}" class="text-emerald-700 dark:text-emerald-400 font-semibold hover:underline">Cek Pemesanan</a> atau Dashboard akun terdaftar.</li>
                        <li>Mengajukan <strong>penghapusan atau anonimisasi permanen</strong> data pribadi (nama tamu, email, nomor HP, NIK terenkripsi, dan referensi email) melalui <strong>prosedur purge PDP</strong> kami—yang juga memastikan data terhapus tidak kembali muncul setelah periode rotasi dump 7 hari berakhir.</li>
                        <li>Mengubah preferensi penyimpanan lokal browser (wishlist &amp; perbandingan hotel tersimpan hanya di <code class="font-mono text-xs bg-gray-100 dark:bg-gray-800 px-1.5 py-0.5 rounded">localStorage</code> perangkat Anda).</li>
                    </ul>
                </section>

                <section aria-labelledby="p-contact" class="space-y-3 max-w-[68ch] pt-6 border-t border-gray-100 dark:border-gray-800">
                    <h2 id="p-contact" class="font-serif text-2xl text-navy-900 dark:text-white text-balance">5. Kontak Perlindungan Data (DPO)</h2>
                    <p class="text-pretty">
                        Permintaan terkait akses, koreksi, atau penghapusan/purge PDP dapat diajukan kepada Tim Privasi Roomify Medan melalui email resmi <a href="mailto:privacy@roomify-medan.example" class="text-emerald-700 dark:text-emerald-400 font-semibold hover:underline">privacy@roomify-medan.example</a> dengan menyertakan kode booking dan alamat email terkait untuk verifikasi kepemilikan.
                    </p>
                </section>

                <nav aria-label="Tautan dokumen legal lainnya" class="pt-6 border-t border-gray-100 dark:border-gray-800 flex flex-wrap items-center gap-3 text-xs font-semibold">
                    <a href="{{ url('/terms-of-service') }}" class="px-4 py-2 rounded-full bg-gray-100 dark:bg-gray-800 text-navy-900 dark:text-gray-200 hover:bg-emerald-50 dark:hover:bg-emerald-950/60 hover:text-emerald-800 transition-colors">
                        Syarat &amp; Ketentuan &rarr;
                    </a>
                    <a href="{{ url('/refund-policy') }}" class="px-4 py-2 rounded-full bg-gray-100 dark:bg-gray-800 text-navy-900 dark:text-gray-200 hover:bg-emerald-50 dark:hover:bg-emerald-950/60 hover:text-emerald-800 transition-colors">
                        Kebijakan Refund &rarr;
                    </a>
                </nav>
            </div>
        </article>
    </div>
</x-app-layout>
