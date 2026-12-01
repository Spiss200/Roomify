<x-app-layout nav-active="landmarks">
    <x-slot name="title">24 Landmark &amp; Destinasi Ikonik Kota Medan — Roomify</x-slot>
    <x-slot name="description">Jelajahi seluruh landmark bersejarah, budaya, dan religi di Kota Medan serta temukan hotel terdekat berbasis Web Semantik.</x-slot>

    <div prefix="schema: https://schema.org/ roomify: https://roomify.example/ontology#"
         typeof="schema:ItemList roomify:LandmarkDirectory"
         class="bg-gray-50 dark:bg-gray-950 min-h-screen">

        <!-- Hero Section -->
        <section aria-labelledby="landmarks-hero-heading"
                 class="relative overflow-hidden bg-navy-900 text-white border-b border-gray-800">
            <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-br from-navy-950 via-navy-900 to-emerald-950/85"></div>
            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
                <!-- Breadcrumb -->
                <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-gray-300 mb-6">
                    <a href="{{ route('home') }}" class="hover:text-emerald-300 transition-colors focus-visible:outline-2 focus-visible:outline-emerald-400 rounded">Beranda</a>
                    <i class="fa-solid fa-chevron-right text-[9px] text-gray-500" aria-hidden="true"></i>
                    <span class="font-semibold text-white">Direktori 24 Landmark Medan</span>
                </nav>

                <div class="max-w-3xl">
                    <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-emerald-500/15 text-emerald-300 text-xs font-semibold uppercase tracking-widest mb-4 border border-emerald-400/30">
                        <i class="fa-solid fa-landmark text-amber-300 text-[11px]" aria-hidden="true"></i>
                        <span>Direktori Web Semantik &bull; 24 Titik Acuan</span>
                    </span>

                    <h1 id="landmarks-hero-heading" class="font-serif text-3xl sm:text-5xl font-normal tracking-tight leading-tight mb-4 text-white">
                        Landmark &amp; Destinasi <span class="italic text-emerald-400">Ikonik</span> Kota Medan
                    </h1>

                    <p class="text-sm sm:text-base text-gray-300 leading-relaxed mb-8 max-w-2xl">
                        Temukan tengara bersejarah, religi, kuliner, dan budaya Kota Medan yang dimodelkan dalam triplestore RDF. Setiap landmark terhubung dengan rekomendasi hotel terdekat secara spasial.
                    </p>

                    <!-- Glassmorphic Search & Sort Form -->
                    <form action="{{ route('landmark.index') }}" method="GET"
                          class="backdrop-blur-xl bg-white/10 border border-white/20 rounded-2xl sm:rounded-full p-2 flex flex-col sm:flex-row items-stretch sm:items-center gap-2 shadow-2xl">
                        <div class="relative flex-1">
                            <label for="landmark-search-q" class="sr-only">Cari nama landmark, jalan, atau kawasan</label>
                            <input type="text"
                                   id="landmark-search-q"
                                   name="q"
                                   value="{{ $q }}"
                                   placeholder="Cari nama landmark, jalan, atau kawasan..."
                                   class="w-full bg-white/95 dark:bg-gray-900/95 text-navy-900 dark:text-white placeholder-gray-500 rounded-xl sm:rounded-full px-4 py-3 pl-10 text-xs sm:text-sm border border-transparent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400">
                            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-emerald-600 text-xs" aria-hidden="true"></i>
                        </div>

                        @if(!empty($selectedCategory))
                            <input type="hidden" name="category" value="{{ $selectedCategory }}">
                        @endif

                        <div class="flex items-center gap-2">
                            <label for="landmark-sort" class="sr-only">Urutkan landmark</label>
                            <select id="landmark-sort"
                                    name="sort"
                                    onchange="this.form.submit()"
                                    class="flex-1 sm:flex-none bg-white/95 dark:bg-gray-900/95 text-navy-900 dark:text-gray-100 rounded-xl sm:rounded-full px-4 py-3 text-xs font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400">
                                <option value="ulasan" {{ $sort === 'ulasan' ? 'selected' : '' }}>Ulasan Terbanyak</option>
                                <option value="rating" {{ $sort === 'rating' ? 'selected' : '' }}>Rating Tertinggi</option>
                                <option value="nama"   {{ $sort === 'nama' ? 'selected' : '' }}>Nama A–Z</option>
                            </select>

                            <button type="submit"
                                    class="px-6 py-3 rounded-xl sm:rounded-full bg-emerald-600 hover:bg-emerald-500 text-white font-semibold text-xs sm:text-sm shadow-sm transition-colors motion-reduce:transition-none flex items-center justify-center gap-2 shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                                <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i>
                                <span>Cari</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </section>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-10">

            <!-- Category Filter Rail -->
            <nav aria-label="Filter kategori landmark" class="flex items-center gap-2 overflow-x-auto pb-2">
                <a href="{{ route('landmark.index', array_merge(request()->except('category'), ['category' => ''])) }}"
                   class="px-4 py-2 rounded-full text-xs font-semibold whitespace-nowrap transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-emerald-600 {{ empty($selectedCategory) ? 'bg-emerald-700 text-white shadow-sm' : 'bg-white dark:bg-gray-900 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-gray-800 hover:border-emerald-500' }}">
                    Semua Kategori ({{ $totalCount }})
                </a>
                @foreach($categories as $cat)
                    <a href="{{ route('landmark.index', array_merge(request()->except('category'), ['category' => $cat])) }}"
                       class="px-4 py-2 rounded-full text-xs font-semibold whitespace-nowrap transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-emerald-600 {{ $selectedCategory === $cat ? 'bg-emerald-700 text-white shadow-sm' : 'bg-white dark:bg-gray-900 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-gray-800 hover:border-emerald-500' }}">
                        {{ $cat }}
                    </a>
                @endforeach
            </nav>

            <!-- Interactive All-Landmarks Map -->
            <section aria-labelledby="map-section-heading"
                     class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-100 dark:border-gray-800 overflow-hidden shadow-sm">
                <div class="px-6 py-4 bg-navy-900 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 id="map-section-heading" class="font-serif text-xl text-white flex items-center gap-2">
                            <i class="fa-solid fa-map-location-dot text-emerald-400 text-base" aria-hidden="true"></i>
                            <span>Peta Sebaran 24 Landmark Kota Medan</span>
                        </h2>
                        <p class="text-xs text-gray-300 mt-0.5">
                            Klik pin pada peta untuk melihat profil landmark dan menelusuri hotel terdekat.
                        </p>
                    </div>
                    <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-amber-500/20 text-amber-200 text-xs font-semibold border border-amber-400/30 shrink-0 self-start sm:self-auto">
                        <span class="w-2 h-2 rounded-full bg-amber-400" aria-hidden="true"></span>
                        <span>24 Landmark Terdata</span>
                    </span>
                </div>
                <div id="all-landmarks-map" class="w-full h-80 sm:h-96 bg-gray-100 dark:bg-gray-800"></div>
            </section>

            <!-- Landmark Cards Grid -->
            <section aria-labelledby="grid-landmarks-heading">
                <div class="flex flex-wrap items-end justify-between gap-4 mb-6">
                    <div>
                        <h2 id="grid-landmarks-heading" class="font-serif text-2xl sm:text-3xl text-navy-900 dark:text-white tracking-tight">
                            Daftar Landmark <span class="italic text-emerald-700 dark:text-emerald-400">({{ count($landmarks) }})</span>
                        </h2>
                        <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-400 mt-1">
                            Pilih landmark untuk melihat detail spasial, peta interaktif, dan hotel terdekat.
                        </p>
                    </div>
                    @if(!empty($q) || !empty($selectedCategory))
                        <a href="{{ route('landmark.index') }}"
                           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-xs font-semibold text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 hover:bg-emerald-100 transition-colors">
                            <i class="fa-solid fa-rotate-left text-[10px]" aria-hidden="true"></i>
                            <span>Reset Filter</span>
                        </a>
                    @endif
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                    @forelse($landmarks as $lm)
                        <article class="relative bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-2xl overflow-hidden shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 motion-reduce:transition-none motion-reduce:transform-none flex flex-col group focus-within:ring-2 focus-within:ring-emerald-600"
                                 property="schema:itemListElement"
                                 typeof="roomify:Landmark schema:TouristAttraction"
                                 about="https://roomify.example/ontology#{{ $lm['id'] }}">

                            <!-- Photo -->
                            <div class="relative aspect-[4/3] bg-gray-100 dark:bg-gray-800 overflow-hidden">
                                <img src="{{ asset($lm['foto']) }}"
                                     alt="{{ $lm['nama'] }} — {{ $lm['alamat'] ?? 'Kota Medan' }}"
                                     property="schema:image"
                                     loading="lazy"
                                     decoding="async"
                                     width="800"
                                     height="600"
                                     class="w-full h-full aspect-[4/3] object-cover group-hover:scale-105 transition-transform duration-500 motion-reduce:transition-none motion-reduce:transform-none"
                                     onerror="this.src='{{ asset('images/placeholder.svg') }}'">

                                <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-t from-navy-950/70 via-transparent to-black/15 pointer-events-none"></div>

                                <span class="absolute top-3 left-3 inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold text-white bg-navy-900/85 backdrop-blur-md border border-white/15">
                                    <i class="fa-solid fa-landmark text-amber-300 text-[10px]" aria-hidden="true"></i>
                                    <span property="roomify:category">{{ $lm['kat'] }}</span>
                                </span>

                                @if(!empty($lm['rating']))
                                    <span class="absolute top-3 right-3 inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold text-white bg-emerald-700/95 backdrop-blur-sm shadow-sm">
                                        <span class="text-amber-200" aria-hidden="true">&#9733;</span>
                                        <span>{{ number_format((float)$lm['rating'], 1) }}</span>
                                    </span>
                                @endif

                                <button type="button"
                                        onclick="event.stopPropagation(); focusLandmarkOnMap({{ $lm['lat'] }}, {{ $lm['lon'] }}, '{{ addslashes($lm['nama']) }}')"
                                        class="relative z-10 absolute bottom-3 right-3 inline-flex items-center gap-1 px-3 py-1 rounded-full text-[11px] font-semibold bg-white/95 dark:bg-gray-900/90 hover:bg-emerald-700 hover:text-white text-navy-900 dark:text-emerald-300 shadow-sm transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-emerald-600">
                                    <i class="fa-solid fa-crosshairs text-[10px]" aria-hidden="true"></i>
                                    <span>Peta</span>
                                </button>
                            </div>

                            <!-- Body -->
                            <div class="p-5 flex-1 flex flex-col justify-between">
                                <div>
                                    <div class="flex items-center justify-between gap-2 mb-2">
                                        <span class="text-[11px] font-semibold text-emerald-800 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 px-2.5 py-0.5 rounded-full border border-emerald-200 dark:border-emerald-800 inline-flex items-center gap-1">
                                            <i class="fa-solid fa-hotel text-[10px]" aria-hidden="true"></i>
                                            <span>{{ $lm['hotel_count'] ?? 12 }} Hotel Sekitar</span>
                                        </span>
                                        @if(!empty($lm['ulasan']))
                                            <span class="text-[11px] text-gray-600 dark:text-gray-400">
                                                {{ number_format((int)$lm['ulasan'], 0, ',', '.') }} ulasan
                                            </span>
                                        @endif
                                    </div>

                                    <h3 class="font-bold text-navy-900 dark:text-white text-base leading-snug mb-1.5 group-hover:text-emerald-700 dark:group-hover:text-emerald-400 transition-colors" property="roomify:name schema:name">
                                        <a href="{{ route('landmark.show', ['id' => $lm['id']]) }}" class="after:absolute after:inset-0 focus:outline-none">
                                            {{ $lm['nama'] }}
                                        </a>
                                    </h3>

                                    <p class="text-xs text-gray-600 dark:text-gray-400 line-clamp-2 mb-3 flex items-start gap-1.5" property="roomify:address schema:address">
                                        <i class="fa-solid fa-location-dot text-emerald-600 dark:text-emerald-400 mt-0.5 shrink-0" aria-hidden="true"></i>
                                        <span>{{ $lm['alamat'] }}</span>
                                    </p>

                                    <div class="text-[11px] font-mono text-gray-500 dark:text-gray-400 mb-3 tabular-nums" property="schema:geo" typeof="schema:GeoCoordinates">
                                        <span property="schema:latitude">{{ $lm['lat'] }}</span>,
                                        <span property="schema:longitude">{{ $lm['lon'] }}</span>
                                    </div>
                                </div>

                                <footer class="pt-3 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between gap-2">
                                    <a href="{{ route('search', ['landmark' => $lm['nama']]) }}"
                                       class="relative z-10 text-xs font-semibold text-gray-700 dark:text-gray-300 hover:text-emerald-700 dark:hover:text-emerald-400 inline-flex items-center gap-1 transition-colors focus-visible:outline-2 focus-visible:outline-emerald-600 rounded px-1">
                                        <i class="fa-solid fa-magnifying-glass text-[10px]" aria-hidden="true"></i>
                                        <span>Hotel Sekitar</span>
                                    </a>
                                    <span aria-hidden="true"
                                          class="px-3.5 py-1.5 rounded-full bg-emerald-700 group-hover:bg-emerald-800 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1 transition-colors">
                                        <span>Detail</span>
                                        <i class="fa-solid fa-chevron-right text-[9px]" aria-hidden="true"></i>
                                    </span>
                                </footer>
                            </div>
                        </article>
                    @empty
                        <div class="col-span-full py-16 text-center bg-white dark:bg-gray-900 rounded-2xl border border-gray-100 dark:border-gray-800">
                            <i class="fa-solid fa-landmark text-4xl mb-3 text-gray-400" aria-hidden="true"></i>
                            <p class="text-base font-bold text-navy-900 dark:text-white">Tidak ada landmark yang sesuai.</p>
                            <p class="text-xs text-gray-600 dark:text-gray-400 mt-1 mb-4">Coba gunakan kata kunci pencarian lain atau reset filter.</p>
                            <a href="{{ route('landmark.index') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold">
                                Reset Filter
                            </a>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>
    </div>

    @push('scripts')
        <script src="https://maps.googleapis.com/maps/api/js?key={{ config('services.google_maps.key') }}&callback=initAllLandmarksMap" async defer></script>
        <script>
            const ALL_LANDMARKS = @json($landmarks);
            let allMap = null;
            let activeInfoWindow = null;

            function initAllLandmarksMap() {
                if (typeof google === 'undefined' || !google.maps) return;

                const center = { lat: 3.5952, lng: 98.6722 };
                allMap = new google.maps.Map(document.getElementById('all-landmarks-map'), {
                    zoom: 13,
                    center: center,
                    mapTypeControl: false,
                    fullscreenControl: true,
                    streetViewControl: false
                });

                const bounds = new google.maps.LatLngBounds();

                ALL_LANDMARKS.forEach(lm => {
                    const lat = parseFloat(lm.lat);
                    const lng = parseFloat(lm.lon);
                    if (isNaN(lat) || isNaN(lng)) return;

                    const pos = { lat, lng };
                    bounds.extend(pos);

                    const lmSvg = `
                        <svg xmlns="http://www.w3.org/2000/svg" width="38" height="48" viewBox="0 0 38 48">
                            <defs>
                                <linearGradient id="lmg_${lm.id}" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" style="stop-color:#f59e0b"/>
                                    <stop offset="100%" style="stop-color:#b45309"/>
                                </linearGradient>
                            </defs>
                            <path d="M19 2C10.7 2 4 8.7 4 17c0 11.3 15 29 15 29s15-17.7 15-29c0-8.3-6.7-15-15-15z"
                                  fill="url(#lmg_${lm.id})" stroke="#ffffff" stroke-width="2"/>
                            <circle cx="19" cy="17" r="6" fill="#ffffff"/>
                            <circle cx="19" cy="17" r="3" fill="#047857"/>
                        </svg>`;

                    const marker = new google.maps.Marker({
                        position: pos,
                        map: allMap,
                        title: lm.nama,
                        icon: {
                            url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(lmSvg),
                            scaledSize: new google.maps.Size(38, 48),
                            anchor: new google.maps.Point(19, 48)
                        }
                    });

                    const info = new google.maps.InfoWindow({
                        content: `<div style="font-family:'Plus Jakarta Sans',sans-serif;padding:6px;max-width:230px;">
                            <span style="font-size:10px;font-weight:700;color:#047857;text-transform:uppercase;">${lm.kat}</span>
                            <h4 style="font-size:13px;font-weight:700;margin:2px 0;color:#0f172a;">${lm.nama}</h4>
                            <p style="font-size:11px;color:#475569;margin:0 0 8px;">${lm.alamat ?? 'Kota Medan'}</p>
                            <div style="display:flex;gap:6px;">
                                <a href="/landmark/${lm.id}" style="background:#0f172a;color:white;font-size:11px;font-weight:600;padding:4px 10px;border-radius:9999px;text-decoration:none;">Detail &rarr;</a>
                                <a href="/search?landmark=${encodeURIComponent(lm.nama)}" style="background:#047857;color:white;font-size:11px;font-weight:600;padding:4px 10px;border-radius:9999px;text-decoration:none;">Hotel Sekitar</a>
                            </div>
                        </div>`
                    });

                    marker.addListener('click', () => {
                        if (activeInfoWindow) activeInfoWindow.close();
                        info.open(allMap, marker);
                        activeInfoWindow = info;
                    });
                });

                if (ALL_LANDMARKS.length > 0) {
                    allMap.fitBounds(bounds, { top: 30, right: 30, bottom: 30, left: 30 });
                }
            }

            function focusLandmarkOnMap(lat, lon, name) {
                if (!allMap) return;
                const behavior = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
                document.getElementById('all-landmarks-map')?.scrollIntoView({ behavior, block: 'center' });
                allMap.panTo({ lat: parseFloat(lat), lng: parseFloat(lon) });
                allMap.setZoom(16);
            }
        </script>
    @endpush
</x-app-layout>
