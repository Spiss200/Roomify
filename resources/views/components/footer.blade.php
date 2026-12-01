<!-- Editorial 4-Column Footer Component -->
<footer class="print:hidden bg-gray-900 text-white border-t border-gray-800 pt-16 pb-10 px-4 sm:px-6 lg:px-8 mt-auto">
    <div class="max-w-7xl mx-auto">

        <!-- Top Grid: 4 Columns (About, Explore, Support, Social) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-10 mb-12">

            <!-- Col 1: About -->
            <div class="space-y-4">
                <a href="{{ route('home') }}"
                   class="inline-flex items-center gap-3 group rounded-full pr-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-400">
                    <x-application-logo aria-hidden="true" class="w-10 h-10 drop-shadow transition-transform duration-200 group-hover:scale-105 motion-reduce:transition-none motion-reduce:transform-none" />
                    <div>
                        <div class="flex items-baseline gap-2">
                            <span class="font-serif text-2xl tracking-tight text-white">Roomify<span class="italic text-emerald-400">.</span></span>
                            <span class="text-[10px] font-semibold uppercase tracking-widest text-emerald-300 bg-emerald-950/80 border border-emerald-800/80 px-2.5 py-0.5 rounded-full">Medan</span>
                        </div>
                        <p class="text-[11px] text-gray-300 font-medium">Curated Stays &amp; Semantic Navigator</p>
                    </div>
                </a>

                <h2 class="text-xs font-semibold uppercase tracking-widest text-gray-300 pt-2">About</h2>
                <p class="text-sm text-gray-300 leading-relaxed max-w-xs">
                    Kurasi <strong class="text-white font-semibold">312 hotel</strong> pilihan di Kota Medan terhubung dengan <strong class="text-white font-semibold">24 landmark</strong> ikonik melalui ontologi RDF/OWL Apache Jena Fuseki.
                </p>

                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-emerald-950/70 border border-emerald-800/70 text-emerald-300 text-xs font-medium">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse motion-reduce:animate-none" aria-hidden="true"></span>
                    <span>Semua Sistem Normal</span>
                </div>
            </div>

            <!-- Col 2: Explore -->
            <div>
                <h2 class="text-xs font-semibold uppercase tracking-widest text-gray-300 mb-5">Explore</h2>
                <ul class="space-y-3 text-sm">
                    <li>
                        <a href="{{ route('search') }}" class="text-gray-300 hover:text-white transition-colors rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-400">
                            Jelajahi 312 Hotel Medan
                        </a>
                    </li>
                    <li>
                        <a href="{{ url('/search?landmark=Istana+Maimun') }}" class="text-gray-300 hover:text-white transition-colors rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-400">
                            Dekat Istana Maimun
                        </a>
                    </li>
                    <li>
                        <a href="{{ url('/search?landmark=Tjong+A+Fie+Mansion') }}" class="text-gray-300 hover:text-white transition-colors rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-400">
                            Dekat Tjong A Fie Mansion
                        </a>
                    </li>
                    <li>
                        <a href="{{ url('/search?landmark=Sun+Plaza') }}" class="text-gray-300 hover:text-white transition-colors rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-400">
                            Dekat Sun Plaza Medan
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('landmark.index') }}" class="text-gray-300 hover:text-white transition-colors rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-400">
                            Direktori 24 Landmark
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('semantik.index') }}" class="text-emerald-400 hover:text-emerald-300 font-semibold transition-colors rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-400">
                            SPARQL Playground &amp; Ontologi →
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('msbd.index') }}" class="text-gray-300 hover:text-white transition-colors rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-400">
                            Demo Database (MariaDB MSBD)
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('wishlist') }}" class="text-gray-300 hover:text-white transition-colors rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-400">
                            Wishlist Hotel Tersimpan
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('booking.lookup') }}" class="text-gray-300 hover:text-white transition-colors rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-400">
                            Cek &amp; Kelola Pemesanan
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Col 3: Support & Legal -->
            <div>
                <h2 class="text-xs font-semibold uppercase tracking-widest text-gray-300 mb-5">Support &amp; Legal</h2>
                <ul class="space-y-3 text-sm text-gray-300">
                    <li>Check-in <strong class="text-white font-semibold">14:00 WIB</strong> • Check-out <strong class="text-white font-semibold">12:00 WIB</strong></li>
                    <li>Verifikasi Tamu: <strong class="text-white font-semibold">e-KTP 16 Digit</strong></li>
                    <li>
                        <a href="{{ route('booking.lookup') }}" class="text-gray-300 hover:text-white underline decoration-gray-600 underline-offset-4 transition-colors rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-400">
                            Cek &amp; Kelola Pemesanan
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('legal.privacy') }}" class="text-gray-300 hover:text-white underline decoration-gray-600 underline-offset-4 transition-colors rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-400">
                            Kebijakan Privasi
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('legal.terms') }}" class="text-gray-300 hover:text-white underline decoration-gray-600 underline-offset-4 transition-colors rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-400">
                            Syarat &amp; Ketentuan
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('legal.refund') }}" class="text-gray-300 hover:text-white underline decoration-gray-600 underline-offset-4 transition-colors rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-400">
                            Kebijakan Refund
                        </a>
                    </li>
                    @auth
                        <li>
                            <a href="{{ route('dashboard') }}" class="text-gray-300 hover:text-white underline decoration-gray-600 underline-offset-4 transition-colors rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-400">
                                Dashboard &amp; Riwayat Pesanan
                            </a>
                        </li>
                    @else
                        <li>
                            <a href="{{ route('login') }}" class="text-gray-300 hover:text-white underline decoration-gray-600 underline-offset-4 transition-colors rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-400">
                                Masuk Akun Member
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('register') }}" class="text-gray-300 hover:text-white underline decoration-gray-600 underline-offset-4 transition-colors rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-400">
                                Daftar Member Baru
                            </a>
                        </li>
                    @endauth
                </ul>
            </div>

            <!-- Col 4: Social -->
            <div class="space-y-5">
                <h2 class="text-xs font-semibold uppercase tracking-widest text-gray-300">Social</h2>
                <p class="text-sm text-gray-300 leading-relaxed">
                    Ikuti kurasi akomodasi editorial dan pembaruan graf pengetahuan wisata Kota Medan.
                </p>

                <ul class="flex items-center gap-3">
                    <li>
                        <a href="https://instagram.com" target="_blank" rel="noopener noreferrer"
                           aria-label="Instagram Roomify"
                           class="w-10 h-10 rounded-full bg-gray-800 hover:bg-emerald-600 border border-gray-700 flex items-center justify-center text-gray-200 hover:text-white transition-colors duration-150 motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-400">
                            <i class="fa-brands fa-instagram text-sm" aria-hidden="true"></i>
                        </a>
                    </li>
                    <li>
                        <a href="https://x.com" target="_blank" rel="noopener noreferrer"
                           aria-label="X Twitter Roomify"
                           class="w-10 h-10 rounded-full bg-gray-800 hover:bg-emerald-600 border border-gray-700 flex items-center justify-center text-gray-200 hover:text-white transition-colors duration-150 motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-400">
                            <i class="fa-brands fa-x-twitter text-sm" aria-hidden="true"></i>
                        </a>
                    </li>
                    <li>
                        <a href="https://github.com/Spiss200/Roomify" target="_blank" rel="noopener noreferrer"
                           aria-label="GitHub Roomify"
                           class="w-10 h-10 rounded-full bg-gray-800 hover:bg-emerald-600 border border-gray-700 flex items-center justify-center text-gray-200 hover:text-white transition-colors duration-150 motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-400">
                            <i class="fa-brands fa-github text-sm" aria-hidden="true"></i>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('semantik.index') }}"
                           aria-label="SPARQL Endpoint Roomify"
                           class="w-10 h-10 rounded-full bg-gray-800 hover:bg-emerald-600 border border-gray-700 flex items-center justify-center text-gray-200 hover:text-white transition-colors duration-150 motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-400">
                            <i class="fa-solid fa-diagram-project text-sm" aria-hidden="true"></i>
                        </a>
                    </li>
                </ul>

                <div class="p-3.5 rounded-2xl bg-gray-800/70 border border-gray-800 text-xs text-gray-300 space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span>Basis Pengetahuan</span>
                        <span class="font-semibold text-white">12.483 Triples</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span>Triplestore</span>
                        <span class="font-semibold text-emerald-400">Apache Jena Fuseki</span>
                    </div>
                </div>
            </div>

        </div>

        <!-- Bottom Bar -->
        <div class="pt-8 border-t border-gray-800 flex flex-col sm:flex-row items-center justify-between text-xs text-gray-400 gap-4">
            <p>&copy; {{ date('Y') }} Roomify Medan. Seluruh hak cipta dilindungi undang-undang.</p>
            <div class="flex items-center gap-4">
                <span>Koleksi Hotel &amp; Web Semantik Kota Medan</span>
                <span aria-hidden="true">•</span>
                <a href="{{ route('semantik.index') }}" class="text-emerald-400 hover:text-emerald-300 font-semibold transition-colors rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-400">
                    Ontologi RDF/OWL
                </a>
            </div>
        </div>

    </div>
</footer>
