<x-app-layout>
    <x-slot name="title">Roomify Medan — Hotel Kurasi &amp; Navigasi Semantik</x-slot>
    <x-slot name="description">Temukan 312 hotel terkurasi di Kota Medan dekat 24 landmark ikonik seperti Istana Maimun, Sun Plaza, dan Tjong A Fie Mansion dengan navigasi semantik SPARQL.</x-slot>

    {{-- =====================================================================
         HERO SECTION PREMIUM (FULL-BLEED BACKDROP + GLASSMORPHIC SEARCH)
    ===================================================================== --}}
    <section aria-labelledby="hero-heading"
             class="relative min-h-[92vh] flex items-center justify-center pt-32 sm:pt-36 pb-20 px-4 sm:px-6 lg:px-8 overflow-hidden bg-navy-950">

        <!-- Full-bleed Hero LCP Image -->
        <img src="{{ asset('images/landmarks/masjid-raya.jpg') }}"
             alt="Arsitektur ikonik Masjid Raya Al-Mashun Kota Medan pada senja hari"
             width="2048"
             height="1365"
             fetchpriority="high"
             decoding="async"
             class="absolute inset-0 w-full h-full object-cover object-center pointer-events-none select-none">

        <!-- Multi-layer Editorial Gradient Overlay (Kontras >= 4.5:1) -->
        <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-b from-navy-950/85 via-navy-900/55 to-navy-950/90"></div>
        <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-r from-navy-950/60 via-transparent to-emerald-950/40"></div>

        <div class="max-w-6xl mx-auto w-full relative z-10">

            <!-- Editorial Hero Copy -->
            <div class="text-center max-w-4xl mx-auto mb-10 sm:mb-12 space-y-5">
                <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-emerald-200 text-xs font-semibold uppercase tracking-widest shadow-sm">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse motion-reduce:animate-none" aria-hidden="true"></span>
                    <span>Koleksi Terkurasi • Kota Medan</span>
                </div>

                <h1 id="hero-heading"
                    class="font-serif text-4xl sm:text-6xl lg:text-7xl text-white tracking-tight leading-[1.06] [text-wrap:balance]">
                    Temukan <span class="italic text-emerald-300 font-normal">ketenangan</span> menginap<br class="hidden sm:inline">
                    di jantung Kota Medan
                </h1>

                <p class="text-base sm:text-lg text-gray-200 max-w-2xl mx-auto leading-relaxed [text-wrap:pretty]">
                    Kurasi 312 hotel pilihan—dari butik bersejarah hingga bintang lima—terhubung langsung dengan 24 landmark ikonik melalui navigasi semantik.
                </p>
            </div>

            <!-- Glassmorphic Search Form (rounded-3xl, 4 kolom: Lokasi, Tanggal, Tamu, Cari) -->
            <search aria-label="Pencarian hotel Medan"
                    class="max-w-5xl mx-auto"
                    x-data="{
                        query: @js((string) request('q', '')),
                        checkin: @js((string) request('checkin', date('Y-m-d'))),
                        checkout: @js((string) request('checkout', date('Y-m-d', strtotime('+1 day')))),
                        suggestions: [],
                        openSuggest: false,
                        timer: null,
                        fetchSuggestions() {
                            clearTimeout(this.timer);
                            const q = this.query.trim();
                            if (q.length < 2) {
                                this.suggestions = [];
                                this.openSuggest = false;
                                return;
                            }
                            this.timer = setTimeout(async () => {
                                try {
                                    const res = await fetch('{{ url('/suggest') }}?q=' + encodeURIComponent(q));
                                    const data = await res.json();
                                    this.suggestions = Array.isArray(data) ? data.slice(0, 6) : [];
                                    this.openSuggest = this.suggestions.length > 0;
                                } catch (e) {
                                    this.suggestions = [];
                                    this.openSuggest = false;
                                }
                            }, 220);
                        },
                        pickSuggestion(name) {
                            this.query = name;
                            this.openSuggest = false;
                            this.$nextTick(() => this.$refs.heroForm.submit());
                        },
                        syncCheckout() {
                            if (this.checkout <= this.checkin) {
                                const d = new Date(this.checkin);
                                d.setDate(d.getDate() + 1);
                                this.checkout = d.toISOString().slice(0, 10);
                            }
                        }
                    }"
                    @click.outside="openSuggest = false"
                    @keydown.escape.window="openSuggest = false">

                <form x-ref="heroForm"
                      action="{{ route('search') }}"
                      method="GET"
                      id="search-form"
                      class="backdrop-blur-xl bg-white/10 border border-white/20 rounded-3xl p-3 sm:p-4 shadow-2xl">

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 sm:gap-3 items-stretch">

                        <!-- Kolom 1: Lokasi / Nama Hotel / Landmark -->
                        <div class="lg:col-span-4 relative flex flex-col justify-center bg-navy-950/45 hover:bg-navy-950/55 border border-white/15 rounded-2xl px-4 py-3 transition-colors focus-within:border-emerald-400 focus-within:ring-2 focus-within:ring-emerald-400/30">
                            <label for="search-q" class="block text-[11px] font-semibold uppercase tracking-wider text-emerald-200 mb-1">
                                <i class="fa-solid fa-location-dot mr-1.5" aria-hidden="true"></i>Lokasi atau Hotel
                            </label>
                            <input type="search"
                                   id="search-q"
                                   name="q"
                                   x-model="query"
                                   @input="fetchSuggestions()"
                                   @focus="if (suggestions.length) openSuggest = true"
                                   list="hero-landmarks-datalist"
                                   autocomplete="off"
                                   autocorrect="off"
                                   autocapitalize="none"
                                   spellcheck="false"
                                   enterkeyhint="search"
                                   placeholder="Istana Maimun, Adimulia, kolam..."
                                   class="w-full bg-transparent border-0 p-0 text-sm sm:text-base font-medium text-white placeholder:text-gray-300 focus:outline-none focus:ring-0">
                            <datalist id="hero-landmarks-datalist">
                                @foreach($landmarks ?? [] as $lm)
                                    <option value="{{ $lm['nama'] }}"></option>
                                @endforeach
                            </datalist>

                            <!-- Live Autocomplete Dropdown -->
                            <ul x-show="openSuggest"
                                style="display: none;"
                                role="listbox"
                                aria-label="Saran hotel dan landmark"
                                class="absolute left-0 right-0 top-full mt-2 bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-2xl shadow-xl overflow-hidden z-50 divide-y divide-gray-100 dark:divide-gray-800">
                                <template x-for="(item, idx) in suggestions" :key="idx">
                                    <li>
                                        <button type="button"
                                                @click="pickSuggestion(item)"
                                                class="w-full text-left px-4 py-3 text-sm text-navy-900 dark:text-gray-100 hover:bg-emerald-50 dark:hover:bg-emerald-950/50 hover:text-emerald-700 dark:hover:text-emerald-300 flex items-center gap-2.5 transition-colors focus-visible:outline-2 focus-visible:outline-emerald-600">
                                            <i class="fa-solid fa-hotel text-emerald-600 dark:text-emerald-400 text-xs" aria-hidden="true"></i>
                                            <span x-text="item" class="truncate font-medium"></span>
                                        </button>
                                    </li>
                                </template>
                            </ul>
                        </div>

                        <!-- Kolom 2: Tanggal Check-in & Check-out -->
                        <div class="lg:col-span-4 grid grid-cols-2 gap-2 bg-navy-950/45 hover:bg-navy-950/55 border border-white/15 rounded-2xl px-4 py-3 transition-colors focus-within:border-emerald-400 focus-within:ring-2 focus-within:ring-emerald-400/30">
                            <div class="pr-2 border-r border-white/15">
                                <label for="hero-checkin" class="block text-[11px] font-semibold uppercase tracking-wider text-emerald-200 mb-1">
                                    <i class="fa-regular fa-calendar mr-1" aria-hidden="true"></i>Check-in
                                </label>
                                <input type="date"
                                       id="hero-checkin"
                                       name="checkin"
                                       x-model="checkin"
                                       @change="syncCheckout()"
                                       min="{{ date('Y-m-d') }}"
                                       class="w-full bg-transparent border-0 p-0 text-xs sm:text-sm font-medium text-white [color-scheme:dark] focus:outline-none focus:ring-0 cursor-pointer">
                            </div>
                            <div class="pl-2">
                                <label for="hero-checkout" class="block text-[11px] font-semibold uppercase tracking-wider text-emerald-200 mb-1">
                                    <i class="fa-regular fa-calendar-check mr-1" aria-hidden="true"></i>Check-out
                                </label>
                                <input type="date"
                                       id="hero-checkout"
                                       name="checkout"
                                       x-model="checkout"
                                       :min="checkin"
                                       class="w-full bg-transparent border-0 p-0 text-xs sm:text-sm font-medium text-white [color-scheme:dark] focus:outline-none focus:ring-0 cursor-pointer">
                            </div>
                        </div>

                        <!-- Kolom 3: Jumlah Tamu -->
                        <div class="lg:col-span-2 flex flex-col justify-center bg-navy-950/45 hover:bg-navy-950/55 border border-white/15 rounded-2xl px-4 py-3 transition-colors focus-within:border-emerald-400 focus-within:ring-2 focus-within:ring-emerald-400/30">
                            <label for="hero-guests" class="block text-[11px] font-semibold uppercase tracking-wider text-emerald-200 mb-1">
                                <i class="fa-solid fa-user-group mr-1.5" aria-hidden="true"></i>Tamu
                            </label>
                            <select id="hero-guests"
                                    name="guests"
                                    class="w-full bg-transparent border-0 p-0 text-sm sm:text-base font-medium text-white focus:outline-none focus:ring-0 cursor-pointer">
                                <option value="1" class="bg-navy-900 text-white" {{ request('guests') == '1' ? 'selected' : '' }}>1 Tamu</option>
                                <option value="2" class="bg-navy-900 text-white" {{ request('guests', '2') == '2' ? 'selected' : '' }}>2 Tamu</option>
                                <option value="3" class="bg-navy-900 text-white" {{ request('guests') == '3' ? 'selected' : '' }}>3 Tamu</option>
                                <option value="4" class="bg-navy-900 text-white" {{ request('guests') == '4' ? 'selected' : '' }}>4 Tamu</option>
                                <option value="5" class="bg-navy-900 text-white" {{ request('guests') == '5' ? 'selected' : '' }}>5+ Tamu</option>
                            </select>
                        </div>

                        <!-- Kolom 4: Tombol Cari -->
                        <div class="lg:col-span-2 flex">
                            <button type="submit"
                                    class="w-full min-h-[54px] px-6 py-3.5 rounded-2xl bg-emerald-600 hover:bg-emerald-500 active:bg-emerald-700 text-white font-semibold text-sm sm:text-base shadow-lg hover:shadow-xl transition-all duration-200 motion-reduce:transition-none flex items-center justify-center gap-2 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                                <i class="fa-solid fa-magnifying-glass text-sm" aria-hidden="true"></i>
                                <span>Cari</span>
                            </button>
                        </div>

                    </div>
                </form>

                <!-- Quick Landmark Pills -->
                <div class="mt-4 flex flex-wrap items-center justify-center gap-2 text-xs">
                    <span class="text-gray-300 font-medium mr-1">Populer:</span>
                    @foreach(['Istana Maimun', 'Sun Plaza', 'Lapangan Merdeka', 'Tjong A Fie Mansion', 'USU'] as $quickLm)
                        <a href="{{ route('search', ['landmark' => $quickLm]) }}"
                           class="px-3.5 py-1.5 rounded-full bg-white/10 hover:bg-white/20 backdrop-blur-md border border-white/15 text-white font-medium transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-400">
                            {{ $quickLm }}
                        </a>
                    @endforeach
                </div>
            </search>

            <!-- Editorial Trust Metrics -->
            <div class="mt-10 sm:mt-12 grid grid-cols-2 md:grid-cols-4 gap-4 max-w-4xl mx-auto text-center">
                <div class="px-4 py-3 rounded-2xl bg-white/5 backdrop-blur-md border border-white/10">
                    <div class="font-serif text-3xl sm:text-4xl text-white">312</div>
                    <div class="text-xs text-emerald-200 font-medium uppercase tracking-wider mt-1">Hotel Terkurasi</div>
                </div>
                <div class="px-4 py-3 rounded-2xl bg-white/5 backdrop-blur-md border border-white/10">
                    <div class="font-serif text-3xl sm:text-4xl text-white">24</div>
                    <div class="text-xs text-emerald-200 font-medium uppercase tracking-wider mt-1">Landmark Ikonik</div>
                </div>
                <div class="px-4 py-3 rounded-2xl bg-white/5 backdrop-blur-md border border-white/10">
                    <div class="font-serif text-3xl sm:text-4xl text-amber-300">4.8<span class="text-xl ml-0.5" aria-hidden="true">★</span></div>
                    <div class="text-xs text-emerald-200 font-medium uppercase tracking-wider mt-1">Rating Kepuasan</div>
                </div>
                <div class="px-4 py-3 rounded-2xl bg-white/5 backdrop-blur-md border border-white/10">
                    <div class="font-serif text-3xl sm:text-4xl text-emerald-300">100%</div>
                    <div class="text-xs text-emerald-200 font-medium uppercase tracking-wider mt-1">Konfirmasi Instan</div>
                </div>
            </div>

        </div>
    </section>

    {{-- =====================================================================
         HOTEL PILIHAN PREMIUM MEDAN
    ===================================================================== --}}
    <section id="hotel-pilihan" class="py-20 px-4 sm:px-6 lg:px-8 bg-gray-50 dark:bg-gray-950 border-t border-gray-100 dark:border-gray-800">
        <div class="max-w-7xl mx-auto">

            <div class="flex flex-col md:flex-row md:items-end justify-between mb-12 gap-4">
                <div>
                    <span class="inline-block text-xs font-semibold uppercase tracking-widest text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 px-3.5 py-1 rounded-full border border-emerald-200/80 dark:border-emerald-800/70">
                        Akomodasi Unggulan
                    </span>
                    <h2 class="font-serif text-3xl sm:text-4xl text-navy-900 dark:text-white mt-3 tracking-tight">
                        Rekomendasi Hotel <span class="italic text-emerald-600 dark:text-emerald-400">Terbaik</span> di Medan
                    </h2>
                    <p class="text-gray-600 dark:text-gray-300 text-sm sm:text-base mt-2 max-w-2xl">
                        Koleksi hotel berbintang dengan fasilitas lengkap dan rating tertinggi dari wisatawan.
                    </p>
                </div>
                <a href="{{ route('search') }}"
                   class="inline-flex items-center gap-2 text-emerald-700 dark:text-emerald-400 hover:text-emerald-800 font-semibold text-sm rounded-full px-4 py-2 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 shadow-sm hover:shadow-md transition-all motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                    <span>Lihat Semua Hotel</span>
                    <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                </a>
            </div>

            @php
                $featuredHotels = [
                    [
                        'id' => 'hotel-005',
                        'nama' => 'Adimulia Hotel Medan',
                        'alamat' => 'Jl. Pangeran Diponegoro No. 8, Medan Petisah',
                        'star' => 5,
                        'rating' => 4.8,
                        'reviews' => 4250,
                        'harga' => 1250000,
                        'foto' => '/images/hotels/adimulia-hotel-medan.jpg',
                        'landmark' => 'Sun Plaza (350 m)',
                        'facilities' => ['Kolam Renang', 'Gym', 'WiFi', 'Spa', 'Restoran']
                    ],
                    [
                        'id' => 'hotel-001',
                        'nama' => "d'primahotel Kualanamu Medan",
                        'alamat' => 'Jalan Sultan Serdang No. 88, Medan',
                        'star' => 4,
                        'rating' => 4.5,
                        'reviews' => 2880,
                        'harga' => 514240,
                        'foto' => '/images/hotels/dprimahotelkualanamumedan/1.jpg',
                        'landmark' => 'Bandara & Railink',
                        'facilities' => ['Kolam Renang', 'Parkir', 'WiFi', 'AC']
                    ],
                    [
                        'id' => 'hotel-002',
                        'nama' => 'Grand City Hall Medan',
                        'alamat' => 'Jl. Balai Kota No. 1, Medan Barat',
                        'star' => 5,
                        'rating' => 4.7,
                        'reviews' => 3120,
                        'harga' => 1100000,
                        'foto' => '/images/hotels/alam-hotel-by-cordela.jpg',
                        'landmark' => 'Lapangan Merdeka (100 m)',
                        'facilities' => ['Kolam Renang', 'Spa', 'Gym', 'WiFi', 'Sarapan']
                    ],
                    [
                        'id' => 'hotel-003',
                        'nama' => 'Santika Premiere Dyandra Hotel',
                        'alamat' => 'Jl. Kapten Maulana Lubis No. 7, Medan Petisah',
                        'star' => 4,
                        'rating' => 4.6,
                        'reviews' => 2640,
                        'harga' => 785000,
                        'foto' => '/images/hotels/antares-hotel.jpg',
                        'landmark' => 'Tjong A Fie Mansion (800 m)',
                        'facilities' => ['Kolam Renang', 'WiFi', 'Parkir', 'AC', 'Sarapan']
                    ],
                ];
            @endphp

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach($featuredHotels as $hotel)
                    <article class="bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-2xl overflow-hidden shadow-sm hover:shadow-xl transition-all duration-300 hover:-translate-y-1 motion-reduce:transition-none motion-reduce:transform-none flex flex-col justify-between group">
                        <div class="relative aspect-[4/3] overflow-hidden bg-gray-100 dark:bg-gray-800">
                            <img src="{{ asset($hotel['foto']) }}"
                                 alt="{{ $hotel['nama'] }}"
                                 loading="lazy"
                                 width="800"
                                 height="600"
                                 class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105 motion-reduce:transition-none motion-reduce:transform-none"
                                 onerror="this.src='{{ asset('images/placeholder.svg') }}'">
                            <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-t from-black/65 via-transparent to-transparent"></div>
                            <span class="absolute top-3 left-3 inline-flex items-center gap-1 bg-navy-900/85 backdrop-blur-sm text-amber-300 text-[11px] font-semibold px-2.5 py-1 rounded-full">
                                <i class="fa-solid fa-star text-[10px]" aria-hidden="true"></i> {{ $hotel['star'] }} Bintang
                            </span>
                            <span class="absolute top-3 right-3 bg-white/95 text-navy-900 text-[11px] font-semibold px-2.5 py-1 rounded-full shadow-sm">
                                ★ {{ $hotel['rating'] }} <span class="text-gray-500">({{ $hotel['reviews'] }})</span>
                            </span>
                            <div class="absolute bottom-2.5 left-3 text-white text-xs font-medium flex items-center gap-1.5">
                                <i class="fa-solid fa-route text-emerald-300" aria-hidden="true"></i>
                                <span>{{ $hotel['landmark'] }}</span>
                            </div>
                        </div>

                        <div class="p-5 flex-1 flex flex-col justify-between">
                            <div>
                                <h3 class="font-bold text-navy-900 dark:text-white text-base leading-snug group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors">
                                    <a href="{{ route('hotel.detail', ['id' => $hotel['id']]) }}" class="focus-visible:outline-2 focus-visible:outline-emerald-600 rounded">
                                        {{ $hotel['nama'] }}
                                    </a>
                                </h3>
                                <p class="text-xs text-gray-600 dark:text-gray-400 mt-1 line-clamp-1">
                                    <i class="fa-solid fa-location-dot text-emerald-600 dark:text-emerald-400 mr-1" aria-hidden="true"></i>{{ $hotel['alamat'] }}
                                </p>

                                <div class="flex flex-wrap gap-1.5 mt-3">
                                    @foreach(array_slice($hotel['facilities'], 0, 3) as $f)
                                        <span class="text-[11px] font-medium bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 px-2.5 py-0.5 rounded-full">
                                            {{ $f }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>

                            <div class="mt-5 pt-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between gap-2">
                                <div>
                                    <span class="text-[11px] text-gray-500 dark:text-gray-400 block">Mulai dari</span>
                                    <span class="text-base font-bold text-navy-900 dark:text-white">Rp {{ number_format($hotel['harga'], 0, ',', '.') }}</span>
                                    <span class="text-[11px] text-gray-500 dark:text-gray-400">/malam</span>
                                </div>
                                <a href="{{ route('hotel.detail', ['id' => $hotel['id']]) }}"
                                   class="px-4 py-2 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs transition-colors flex items-center gap-1.5 shadow-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                                    <span>Detail</span>
                                    <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

        </div>
    </section>

    {{-- =====================================================================
         DESTINASI LANDMARK MEDAN (24 ICONIC LANDMARKS)
    ===================================================================== --}}
    <section id="destinasi" class="py-20 px-4 sm:px-6 lg:px-8 bg-white dark:bg-gray-900 border-t border-gray-100 dark:border-gray-800">
        <div class="max-w-7xl mx-auto">

            <div class="text-center max-w-3xl mx-auto mb-14">
                <span class="inline-block text-xs font-semibold uppercase tracking-widest text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 px-3.5 py-1 rounded-full border border-emerald-200/80 dark:border-emerald-800/70">
                    Pusat Daya Tarik Kota Medan
                </span>
                <h2 class="font-serif text-3xl sm:text-4xl text-navy-900 dark:text-white mt-3 mb-4 tracking-tight">
                    Jelajahi Hotel Dekat <span class="italic text-emerald-600 dark:text-emerald-400">Landmark Ikonik</span>
                </h2>
                <p class="text-gray-600 dark:text-gray-300 text-sm sm:text-base leading-relaxed">
                    Pilih landmark favorit Anda di Kota Medan dan temukan puluhan akomodasi terbaik di sekitarnya dengan jarak tempuh terdekat.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                @foreach($landmarks ?? [] as $lm)
                    <article class="bg-white dark:bg-gray-950 border border-gray-100 dark:border-gray-800 rounded-2xl overflow-hidden shadow-sm hover:shadow-xl transition-all duration-300 hover:-translate-y-1 motion-reduce:transition-none motion-reduce:transform-none flex flex-col justify-between group">
                        <div>
                            <a href="{{ route('landmark.show', ['id' => $lm['id']]) }}" class="block relative aspect-[4/3] overflow-hidden bg-gray-100 dark:bg-gray-800">
                                <img src="{{ asset($lm['foto'] ?? 'images/placeholder.svg') }}"
                                     alt="{{ $lm['nama'] }}"
                                     loading="lazy"
                                     width="800"
                                     height="600"
                                     class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105 motion-reduce:transition-none motion-reduce:transform-none"
                                     onerror="this.src='{{ asset('images/placeholder.svg') }}'">
                                <span class="absolute top-3 right-3 text-[11px] font-semibold px-3 py-1 rounded-full bg-navy-900/85 text-white backdrop-blur-md">
                                    <i class="fa-solid fa-landmark text-amber-300 mr-1" aria-hidden="true"></i>{{ $lm['kat'] ?? 'Landmark' }}
                                </span>
                            </a>
                            <div class="p-5 pb-3">
                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                    <h3 class="font-bold text-navy-900 dark:text-white text-base group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors line-clamp-1">
                                        <a href="{{ route('landmark.show', ['id' => $lm['id']]) }}" class="focus-visible:outline-2 focus-visible:outline-emerald-600 rounded">
                                            {{ $lm['nama'] }}
                                        </a>
                                    </h3>
                                    @if(!empty($lm['rating']))
                                        <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/60 px-2 py-0.5 rounded-full border border-amber-200 dark:border-amber-900 shrink-0">
                                            <i class="fa-solid fa-star text-[9px]" aria-hidden="true"></i>{{ $lm['rating'] }}
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs text-gray-600 dark:text-gray-400 flex items-start gap-1.5 mb-2 line-clamp-1">
                                    <i class="fa-solid fa-location-dot text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5" aria-hidden="true"></i>
                                    <span>{{ $lm['alamat'] ?? 'Kota Medan' }}</span>
                                </p>
                            </div>
                        </div>

                        <div class="px-5 pb-5 pt-3 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between gap-2">
                            <a href="{{ route('landmark.show', ['id' => $lm['id']]) }}"
                               class="text-xs font-semibold text-gray-700 dark:text-gray-300 hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors flex items-center gap-1">
                                <span>Profil</span>
                                <i class="fa-solid fa-circle-info text-[10px]" aria-hidden="true"></i>
                            </a>
                            <a href="{{ route('search', ['landmark' => $lm['nama']]) }}"
                               class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-3.5 py-1.5 rounded-full shadow-sm flex items-center gap-1.5 transition-colors">
                                <span>Hotel Terdekat</span>
                                <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-12 text-center flex flex-wrap items-center justify-center gap-4">
                <a href="{{ route('landmark.index') }}"
                   class="inline-flex items-center gap-2 px-7 py-3.5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-sm shadow-sm hover:shadow-xl transition-all motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                    <i class="fa-solid fa-landmark text-emerald-200" aria-hidden="true"></i>
                    <span>Buka Direktori 24 Landmark &amp; Peta Interaktif</span>
                    <i class="fa-solid fa-chevron-right text-xs" aria-hidden="true"></i>
                </a>
                <a href="{{ route('search') }}"
                   class="inline-flex items-center gap-2 px-7 py-3.5 rounded-full bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 text-navy-900 dark:text-white font-semibold text-sm border border-gray-200 dark:border-gray-700 shadow-sm hover:shadow-md transition-all motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                    <i class="fa-solid fa-hotel text-emerald-600 dark:text-emerald-400" aria-hidden="true"></i>
                    <span>Jelajahi Seluruh 312 Hotel di Medan</span>
                    <i class="fa-solid fa-chevron-right text-xs" aria-hidden="true"></i>
                </a>
            </div>

        </div>
    </section>

    {{-- =====================================================================
         KEUNGGULAN MEMESAN DI ROOMIFY
    ===================================================================== --}}
    <section id="keunggulan" class="py-20 px-4 sm:px-6 lg:px-8 bg-gray-50 dark:bg-gray-950 border-t border-gray-100 dark:border-gray-800">
        <div class="max-w-7xl mx-auto">

            <div class="text-center max-w-3xl mx-auto mb-14">
                <span class="inline-block text-xs font-semibold uppercase tracking-widest text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 px-3.5 py-1 rounded-full border border-emerald-200/80 dark:border-emerald-800/70">
                    Pengalaman Menginap Nyaman &amp; Pasti
                </span>
                <h2 class="font-serif text-3xl sm:text-4xl text-navy-900 dark:text-white mt-3 mb-4 tracking-tight">
                    Kenapa Memesan di <span class="italic text-emerald-600 dark:text-emerald-400">Roomify</span>?
                </h2>
                <p class="text-gray-600 dark:text-gray-300 text-sm sm:text-base leading-relaxed">
                    Nikmati kemudahan reservasi hotel dengan harga transparan, navigasi rute Google Maps langsung dari ponsel Anda, serta jaminan check-in tepat waktu.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <article class="bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-2xl p-6 sm:p-8 shadow-sm hover:shadow-xl transition-shadow motion-reduce:transition-none flex flex-col justify-between">
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-xl mb-5 border border-emerald-200/70 dark:border-emerald-800/70">
                            <i class="fa-solid fa-tags" aria-hidden="true"></i>
                        </div>
                        <h3 class="text-xl font-bold text-navy-900 dark:text-white mb-2">Garansi Harga Transparan</h3>
                        <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed mb-4">
                            Harga final tanpa biaya tersembunyi. Pilihan metode pembayaran instan terlengkap via QRIS, Virtual Account, GoPay, dan OVO.
                        </p>
                        <div class="bg-emerald-50 dark:bg-emerald-950/40 rounded-2xl p-3 border border-emerald-200/70 dark:border-emerald-800/60 text-xs text-emerald-800 dark:text-emerald-300 font-semibold flex items-center gap-2">
                            <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                            <span>E-Voucher &amp; Bukti Pemesanan Terbit Instan</span>
                        </div>
                    </div>
                    <div class="mt-6 pt-4 border-t border-gray-100 dark:border-gray-800 flex items-center gap-2 text-xs text-emerald-700 dark:text-emerald-400 font-semibold">
                        <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                        <span>Pembayaran 100% Aman &amp; Terverifikasi</span>
                    </div>
                </article>

                <article class="bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-2xl p-6 sm:p-8 shadow-sm hover:shadow-xl transition-shadow motion-reduce:transition-none flex flex-col justify-between">
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-navy-50 dark:bg-gray-800 text-navy-900 dark:text-emerald-400 flex items-center justify-center text-xl mb-5 border border-gray-200 dark:border-gray-700">
                            <i class="fa-solid fa-route" aria-hidden="true"></i>
                        </div>
                        <h3 class="text-xl font-bold text-navy-900 dark:text-white mb-2">Navigasi Google Maps Presisi</h3>
                        <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed mb-4">
                            Roomify dilengkapi panduan navigasi langsung dari lokasi GPS Anda ke lobi hotel tujuan di Kota Medan beserta estimasi waktu tempuh.
                        </p>
                        <div class="bg-gray-100 dark:bg-gray-800 rounded-2xl p-3 border border-gray-200/70 dark:border-gray-700 text-xs text-navy-900 dark:text-gray-200 font-semibold flex items-center gap-2">
                            <i class="fa-solid fa-diamond-turn-right" aria-hidden="true"></i>
                            <span>Turn-by-turn Navigation &amp; Estimasi Waktu</span>
                        </div>
                    </div>
                    <div class="mt-6 pt-4 border-t border-gray-100 dark:border-gray-800 flex items-center gap-2 text-xs text-navy-900 dark:text-gray-300 font-semibold">
                        <i class="fa-solid fa-location-dot text-emerald-600 dark:text-emerald-400" aria-hidden="true"></i>
                        <span>Terintegrasi 24 Landmark Populer Medan</span>
                    </div>
                </article>

                <article class="bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-2xl p-6 sm:p-8 shadow-sm hover:shadow-xl transition-shadow motion-reduce:transition-none flex flex-col justify-between">
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-xl mb-5 border border-emerald-200/70 dark:border-emerald-800/70">
                            <i class="fa-solid fa-bell-concierge" aria-hidden="true"></i>
                        </div>
                        <h3 class="text-xl font-bold text-navy-900 dark:text-white mb-2">Waktu Pasti &amp; AI Concierge</h3>
                        <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed mb-4">
                            Waktu Check-In resmi pukul 14:00 WIB dan Check-Out pukul 12:00 WIB. Didampingi asisten cerdas Roomify AI yang siap membantu 24 jam.
                        </p>
                        <div class="bg-emerald-50 dark:bg-emerald-950/40 rounded-2xl p-3 border border-emerald-200/70 dark:border-emerald-800/60 text-xs text-emerald-800 dark:text-emerald-300 font-semibold flex items-center gap-2">
                            <i class="fa-solid fa-id-card" aria-hidden="true"></i>
                            <span>Verifikasi NIK e-KTP 16 Digit Terenkripsi</span>
                        </div>
                    </div>
                    <div class="mt-6 pt-4 border-t border-gray-100 dark:border-gray-800 flex items-center gap-2 text-xs text-emerald-700 dark:text-emerald-400 font-semibold">
                        <i class="fa-solid fa-robot" aria-hidden="true"></i>
                        <span>Layanan AI Concierge Siap 24 Jam</span>
                    </div>
                </article>
            </div>

        </div>
    </section>
</x-app-layout>
