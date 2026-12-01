<x-app-layout nav-active="landmarks">
    <x-slot name="title">{{ $landmark['nama'] }} — Landmark &amp; Hotel Terdekat Medan | Roomify</x-slot>
    <x-slot name="description">Temukan rekomendasi hotel terdekat di sekitar {{ $landmark['nama'] }}, {{ $landmark['alamat'] ?? 'Kota Medan' }}.</x-slot>
    <x-slot name="ogImage">{{ asset($landmark['foto'] ?? 'images/placeholder.svg') }}</x-slot>

    <div prefix="schema: https://schema.org/ roomify: https://roomify.example/ontology#"
         typeof="roomify:Landmark schema:TouristAttraction"
         about="https://roomify.example/ontology#{{ $landmark['id'] }}"
         class="bg-gray-50 dark:bg-gray-950 min-h-screen">

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-10">

            <!-- Breadcrumb -->
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-400">
                <a href="{{ route('home') }}" class="hover:text-emerald-700 dark:hover:text-emerald-400 transition-colors">Beranda</a>
                <i class="fa-solid fa-chevron-right text-[9px] text-gray-400" aria-hidden="true"></i>
                <a href="{{ route('landmark.index') }}" class="hover:text-emerald-700 dark:hover:text-emerald-400 transition-colors">24 Landmark</a>
                <i class="fa-solid fa-chevron-right text-[9px] text-gray-400" aria-hidden="true"></i>
                <span class="font-semibold text-navy-900 dark:text-white" property="schema:name">{{ $landmark['nama'] }}</span>
            </nav>

            <!-- Editorial Split Hero Card -->
            <section aria-labelledby="landmark-title"
                     class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-100 dark:border-gray-800 shadow-sm overflow-hidden">
                <div class="grid grid-cols-1 lg:grid-cols-12">
                    <!-- Photo -->
                    <div class="lg:col-span-5 relative aspect-[4/3] lg:aspect-auto lg:min-h-[380px] bg-gray-100 dark:bg-gray-800 overflow-hidden">
                        <img src="{{ asset($landmark['foto'] ?? 'images/placeholder.svg') }}"
                             alt="{{ $landmark['nama'] }} — {{ $landmark['alamat'] ?? 'Kota Medan' }}"
                             property="schema:image"
                             width="800"
                             height="600"
                             fetchpriority="high"
                             class="w-full h-full object-cover"
                             onerror="this.src='{{ asset('images/placeholder.svg') }}'">
                        <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-t from-navy-950/60 via-transparent to-transparent lg:hidden"></div>
                        <div class="absolute top-4 left-4 flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold text-white bg-navy-900/85 backdrop-blur-md border border-white/15">
                                <i class="fa-solid fa-landmark text-amber-300 text-[11px]" aria-hidden="true"></i>
                                <span property="roomify:category">{{ $landmark['kat'] ?? 'Landmark' }}</span>
                            </span>
                            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-semibold text-white bg-emerald-700/90 backdrop-blur-md">
                                <i class="fa-solid fa-circle-check text-[10px]" aria-hidden="true"></i>
                                <span>Titik Wisata</span>
                            </span>
                        </div>
                    </div>

                    <!-- Details -->
                    <div class="lg:col-span-7 p-6 sm:p-8 flex flex-col justify-between gap-6">
                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                                <span class="text-xs font-semibold text-emerald-700 dark:text-emerald-400 uppercase tracking-widest flex items-center gap-1.5">
                                    <span class="h-px w-5 bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>
                                    Tengara Ikonik Kota Medan
                                </span>
                                @if(!empty($landmark['rating']))
                                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold text-emerald-800 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800">
                                        <span class="text-amber-500" aria-hidden="true">&#9733;</span>
                                        <span>{{ $landmark['rating'] }}</span>
                                        @if(!empty($landmark['ulasan']))
                                            <span class="text-gray-600 dark:text-gray-400 font-normal">({{ number_format((int)$landmark['ulasan'], 0, ',', '.') }} ulasan)</span>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            <h1 id="landmark-title" class="font-serif text-3xl sm:text-4xl lg:text-5xl font-normal text-navy-900 dark:text-white leading-tight mb-3" property="roomify:name schema:name">
                                {{ $landmark['nama'] }}
                            </h1>

                            <p class="text-sm text-gray-600 dark:text-gray-300 flex items-start gap-2 mb-5" property="roomify:address schema:address">
                                <i class="fa-solid fa-location-dot text-emerald-600 dark:text-emerald-400 mt-1 shrink-0" aria-hidden="true"></i>
                                <span>{{ $landmark['alamat'] ?? 'Kota Medan, Sumatera Utara' }}</span>
                            </p>

                            <!-- Coordinates & Triplestore Meta -->
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-4 rounded-2xl bg-gray-50 dark:bg-gray-800/70 border border-gray-100 dark:border-gray-800 text-xs mb-5"
                                 property="schema:geo" typeof="schema:GeoCoordinates">
                                <div>
                                    <span class="text-[11px] uppercase font-semibold text-gray-500 dark:text-gray-400 block">Latitude</span>
                                    <span class="font-mono font-bold text-navy-900 dark:text-white tabular-nums" property="schema:latitude">{{ $landmark['lat'] }}</span>
                                </div>
                                <div>
                                    <span class="text-[11px] uppercase font-semibold text-gray-500 dark:text-gray-400 block">Longitude</span>
                                    <span class="font-mono font-bold text-navy-900 dark:text-white tabular-nums" property="schema:longitude">{{ $landmark['lon'] }}</span>
                                </div>
                                <div>
                                    <span class="text-[11px] uppercase font-semibold text-gray-500 dark:text-gray-400 block">URI Ontologi</span>
                                    <code class="font-mono text-emerald-700 dark:text-emerald-400 font-semibold">roomify:{{ $landmark['id'] }}</code>
                                </div>
                            </div>

                            <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-300 leading-relaxed">
                                Pusat daya tarik wisata Kota Medan. Jelajahi hotel terdekat yang terhubung secara semantik lewat relasi <code class="text-xs bg-emerald-50 dark:bg-gray-800 text-emerald-800 dark:text-emerald-300 px-2 py-0.5 rounded-full font-mono">roomify:nearLandmark</code>.
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-3 pt-4 border-t border-gray-100 dark:border-gray-800">
                            <a href="{{ route('search', ['landmark' => $landmark['nama']]) }}"
                               class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full text-xs sm:text-sm font-semibold text-white bg-emerald-700 hover:bg-emerald-800 shadow-sm transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                                <i class="fa-solid fa-hotel" aria-hidden="true"></i>
                                <span>Lihat Semua Hotel Sekitar Landmark Ini</span>
                            </a>
                            <button type="button"
                                    onclick="openExternalGoogleMaps({{ $landmark['lat'] }}, {{ $landmark['lon'] }})"
                                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full text-xs font-semibold text-navy-900 dark:text-gray-200 bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors focus-visible:outline-2 focus-visible:outline-emerald-600">
                                <i class="fa-solid fa-arrow-up-right-from-square text-[11px] text-emerald-700 dark:text-emerald-400" aria-hidden="true"></i>
                                <span>Google Maps</span>
                            </button>
                            <button type="button"
                                    onclick="openExternalOpenStreetMap({{ $landmark['lat'] }}, {{ $landmark['lon'] }})"
                                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full text-xs font-semibold text-navy-900 dark:text-gray-200 bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors focus-visible:outline-2 focus-visible:outline-emerald-600">
                                <i class="fa-solid fa-map text-[11px] text-emerald-700 dark:text-emerald-400" aria-hidden="true"></i>
                                <span>OpenStreetMap</span>
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Interactive Map & Routing Section -->
            <section aria-labelledby="lm-map-heading"
                     class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-100 dark:border-gray-800 overflow-hidden shadow-sm">
                <div class="px-6 py-4 bg-navy-900 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 id="lm-map-heading" class="font-serif text-xl text-white flex items-center gap-2">
                            <i class="fa-solid fa-map-location-dot text-emerald-400 text-base" aria-hidden="true"></i>
                            <span>Peta Interaktif &amp; Navigasi Hotel Sekitar</span>
                        </h2>
                        <p class="text-xs text-gray-300 mt-0.5">
                            Pin emas menandai <strong class="text-white">{{ $landmark['nama'] }}</strong>, pin emerald menandai hotel terdekat.
                        </p>
                    </div>
                    <div class="flex items-center gap-2 text-xs">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-500/20 text-amber-200 font-semibold border border-amber-400/30">
                            <span class="w-2 h-2 rounded-full bg-amber-400" aria-hidden="true"></span> Landmark
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-200 font-semibold border border-emerald-400/30">
                            <span class="w-2 h-2 rounded-full bg-emerald-400" aria-hidden="true"></span> Hotel
                        </span>
                    </div>
                </div>

                <!-- Route Info Bar -->
                <div id="landmark-route-bar" class="hidden px-6 py-3 bg-navy-950 text-white text-xs flex flex-wrap items-center justify-between gap-2 border-b border-white/10">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 motion-safe:animate-ping" aria-hidden="true"></span>
                        <span class="font-semibold text-emerald-300">Rute dari Landmark:</span>
                        <span id="landmark-route-destination" class="font-bold text-white truncate max-w-[220px]">Hotel Tujuan</span>
                        <span id="landmark-route-stats" class="px-2.5 py-0.5 rounded-full bg-white/10 text-[11px] font-semibold text-emerald-300">0 km &middot; 0 mnt</span>
                        <span id="landmark-route-engine-badge" class="px-2.5 py-0.5 rounded-full bg-emerald-700 text-[10px] font-semibold text-white">OSRM Engine</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <a id="btn-open-gmaps-lm" href="#" target="_blank" rel="noopener noreferrer" class="px-3 py-1 rounded-full bg-emerald-700 hover:bg-emerald-600 text-white text-[11px] font-semibold transition-colors">
                            <i class="fa-solid fa-arrow-up-right-from-square mr-1" aria-hidden="true"></i> Google Maps
                        </a>
                        <button type="button" onclick="clearLandmarkRoute()" class="px-3 py-1 rounded-full bg-white/10 hover:bg-white/20 text-white text-[11px] font-semibold transition-colors">
                            <i class="fa-solid fa-xmark mr-1" aria-hidden="true"></i> Tutup Rute
                        </button>
                    </div>
                </div>

                <div id="landmark-map" class="w-full h-80 sm:h-96 bg-gray-100 dark:bg-gray-800"></div>
            </section>

            <!-- Nearest Hotels Grid (Using Premium Card Hotel Component) -->
            <section data-reveal aria-labelledby="nearest-hotels-heading">
                <div class="flex flex-wrap items-end justify-between gap-4 mb-6">
                    <div>
                        <span class="text-xs font-semibold uppercase tracking-widest text-emerald-700 dark:text-emerald-400">Kurasi Akomodasi Terdekat</span>
                        <h2 id="nearest-hotels-heading" class="font-serif text-2xl sm:text-3xl text-navy-900 dark:text-white tracking-tight mt-1">
                            12 Rekomendasi Hotel <span class="italic text-emerald-700 dark:text-emerald-400">Terdekat</span>
                        </h2>
                        <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-400 mt-1">
                            Diurutkan berdasarkan jarak spasial terdekat dari {{ $landmark['nama'] }}.
                        </p>
                    </div>
                    <a href="{{ route('search', ['landmark' => $landmark['nama']]) }}"
                       class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-xs font-semibold text-emerald-700 dark:text-emerald-400 hover:border-emerald-500 shadow-sm transition-colors">
                        <span>Lihat Semua</span>
                        <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    @forelse($nearestHotels as $h)
                        <x-card-hotel :hotel="$h"
                                      :landmarks="$allLandmarks ?? []"
                                      :selected-landmark="$landmark['nama']" />
                    @empty
                        <div class="col-span-full py-12 text-center bg-white dark:bg-gray-900 rounded-2xl border border-gray-100 dark:border-gray-800">
                            <p class="text-sm text-gray-600 dark:text-gray-400">Tidak ada hotel ditemukan di sekitar landmark ini.</p>
                        </div>
                    @endforelse
                </div>
            </section>

            <!-- Other Landmarks Rail -->
            <section aria-labelledby="other-landmarks-heading"
                     class="bg-white dark:bg-gray-900 rounded-2xl p-6 sm:p-8 border border-gray-100 dark:border-gray-800 shadow-sm">
                <h2 id="other-landmarks-heading" class="font-serif text-xl sm:text-2xl text-navy-900 dark:text-white mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-compass text-emerald-600 dark:text-emerald-400 text-lg" aria-hidden="true"></i>
                    <span>Jelajahi Landmark Medan Lainnya (24 Titik Lokasi)</span>
                </h2>
                <div class="flex flex-wrap gap-2">
                    @foreach($allLandmarks as $alm)
                        <a href="{{ route('landmark.show', ['id' => $alm['id']]) }}"
                           class="px-3.5 py-1.5 rounded-full text-xs font-medium border transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-emerald-600 {{ $alm['id'] === $landmark['id'] ? 'bg-emerald-700 text-white border-emerald-700 font-semibold shadow-sm' : 'bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:border-emerald-500 hover:text-emerald-700 dark:hover:text-emerald-400' }}">
                            {{ $alm['name'] }}
                        </a>
                    @endforeach
                </div>
            </section>

        </div>
    </div>

    <x-compare-bar />

    @push('scripts')
        <script src="https://maps.googleapis.com/maps/api/js?key={{ config('services.google_maps.key') }}&callback=initLandmarkMap" async defer></script>
        <script>
            const LANDMARK = {
                id: @json($landmark['id']),
                name: @json($landmark['nama']),
                lat: {{ (float)($landmark['lat'] ?? 3.5952) }},
                lon: {{ (float)($landmark['lon'] ?? 98.6722) }}
            };

            const HOTELS = @json($nearestHotels);
            let landmarkMap = null;
            let activeLmPolyline = null;
            let directionsService = null;
            let directionsRenderer = null;

            function initLandmarkMap() {
                if (typeof google === 'undefined' || !google.maps) return;

                const center = { lat: LANDMARK.lat, lng: LANDMARK.lon };
                landmarkMap = new google.maps.Map(document.getElementById('landmark-map'), {
                    zoom: 14,
                    center: center,
                    mapTypeControl: false,
                    fullscreenControl: true,
                    streetViewControl: false
                });

                try {
                    directionsService = new google.maps.DirectionsService();
                    directionsRenderer = new google.maps.DirectionsRenderer({
                        map: landmarkMap,
                        suppressMarkers: false,
                        polylineOptions: { strokeColor: '#059669', strokeWeight: 5 }
                    });
                } catch (e) {
                    console.warn('Google directions not available, will use OpenStreetMap OSRM fallback', e);
                }

                const lmSvg = `
                    <svg xmlns="http://www.w3.org/2000/svg" width="46" height="58" viewBox="0 0 38 50">
                        <defs>
                            <linearGradient id="lmg" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" style="stop-color:#f59e0b"/>
                                <stop offset="100%" style="stop-color:#b45309"/>
                            </linearGradient>
                        </defs>
                        <path d="M19 2C10.7 2 4 8.7 4 17c0 11.3 15 29 15 29s15-17.7 15-29c0-8.3-6.7-15-15-15z"
                              fill="url(#lmg)" stroke="#ffffff" stroke-width="2"/>
                        <circle cx="19" cy="17" r="7" fill="#ffffff"/>
                        <circle cx="19" cy="17" r="3.5" fill="#0f172a"/>
                    </svg>`;

                const marker = new google.maps.Marker({
                    position: center,
                    map: landmarkMap,
                    title: LANDMARK.name,
                    zIndex: 9999,
                    icon: {
                        url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(lmSvg),
                        scaledSize: new google.maps.Size(46, 58),
                        anchor: new google.maps.Point(23, 58)
                    }
                });

                const lmInfo = new google.maps.InfoWindow({
                    content: `<div style="font-family:'Plus Jakarta Sans',sans-serif;padding:6px;max-width:210px;">
                        <span style="font-size:10px;font-weight:700;color:#b45309;text-transform:uppercase;">Landmark Acuan</span>
                        <h4 style="font-size:13px;font-weight:700;margin:2px 0;color:#0f172a;">${LANDMARK.name}</h4>
                    </div>`
                });
                marker.addListener('click', () => lmInfo.open(landmarkMap, marker));

                const bounds = new google.maps.LatLngBounds();
                bounds.extend(center);

                HOTELS.forEach(h => {
                    if (h.latitude && h.longitude) {
                        const pos = { lat: parseFloat(h.latitude), lng: parseFloat(h.longitude) };
                        bounds.extend(pos);

                        const hMarker = new google.maps.Marker({
                            position: pos,
                            map: landmarkMap,
                            title: h.nama,
                            icon: {
                                path: google.maps.SymbolPath.CIRCLE,
                                scale: 7,
                                fillColor: '#059669',
                                fillOpacity: 0.95,
                                strokeColor: '#ffffff',
                                strokeWeight: 2
                            }
                        });

                        const info = new google.maps.InfoWindow({
                            content: `<div style="font-family:'Plus Jakarta Sans',sans-serif;padding:6px;max-width:220px;">
                                <strong style="font-size:12px;color:#0f172a;">${h.nama}</strong><br>
                                <span style="font-size:11px;color:#475569;">${h.jarak ? 'Jarak: ' + h.jarak : ''}</span><br>
                                <div style="margin-top:6px;display:flex;gap:6px;align-items:center;">
                                    <button type="button" onclick="startRouteFromLandmark(${h.latitude}, ${h.longitude}, '${addslashes(h.nama)}')"
                                            style="background:#047857;color:white;font-size:11px;font-weight:600;padding:4px 10px;border-radius:9999px;border:none;cursor:pointer;">
                                        Rute
                                    </button>
                                    <a href="/hotel/${h.id}" style="color:#0f172a;font-size:11px;font-weight:700;text-decoration:underline;">Detail &rarr;</a>
                                </div>
                            </div>`
                        });

                        hMarker.addListener('click', () => info.open(landmarkMap, hMarker));
                    }
                });

                landmarkMap.fitBounds(bounds);
            }

            window.startNavigationToHotel = function (lat, lng, name) {
                startRouteFromLandmark(lat, lng, name);
            };

            window.focusHotelOnMap = function (id, lat, lng) {
                if (!landmarkMap) return;
                const behavior = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
                document.getElementById('landmark-map')?.scrollIntoView({ behavior, block: 'center' });
                landmarkMap.panTo({ lat: parseFloat(lat), lng: parseFloat(lng) });
                landmarkMap.setZoom(16);
            };

            async function startRouteFromLandmark(destLat, destLng, destName) {
                if (!landmarkMap) return;
                const behavior = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
                document.getElementById('landmark-map')?.scrollIntoView({ behavior, block: 'center' });

                const origin = { lat: LANDMARK.lat, lng: LANDMARK.lon };
                const destination = { lat: parseFloat(destLat), lng: parseFloat(destLng) };

                if (directionsService && directionsRenderer) {
                    directionsService.route(
                        {
                            origin: origin,
                            destination: destination,
                            travelMode: google.maps.TravelMode.DRIVING
                        },
                        function(result, status) {
                            if (status === google.maps.DirectionsStatus.OK) {
                                if (activeLmPolyline) activeLmPolyline.setMap(null);
                                directionsRenderer.setDirections(result);
                                const leg = result.routes[0].legs[0];
                                showLandmarkRouteBar(destName, leg.distance.text, leg.duration.text, 'Google Maps', origin, destination);
                            } else {
                                routeWithOSRM(origin, destination, destName);
                            }
                        }
                    );
                } else {
                    routeWithOSRM(origin, destination, destName);
                }
            }

            async function routeWithOSRM(origin, destination, destName) {
                try {
                    const url = `https://router.project-osrm.org/route/v1/driving/${origin.lng},${origin.lat};${destination.lng},${destination.lat}?overview=full&geometries=geojson&steps=true`;
                    const res = await fetch(url);
                    if (!res.ok) throw new Error('OSRM error');
                    const data = await res.json();
                    if (data.code === 'Ok' && data.routes && data.routes.length > 0) {
                        const r = data.routes[0];
                        const coords = r.geometry.coordinates.map(c => ({ lat: c[1], lng: c[0] }));
                        const km = (r.distance / 1000).toFixed(1) + ' km';
                        const mins = Math.max(1, Math.round(r.duration / 60)) + ' mnt';
                        renderPolyline(coords);
                        showLandmarkRouteBar(destName, km, mins, 'OpenStreetMap (OSRM)', origin, destination);
                        return;
                    }
                } catch (e) {}

                const dist = calcDist(origin.lat, origin.lng, destination.lat, destination.lng);
                const kmStr = dist.toFixed(1) + ' km';
                const minsStr = Math.max(1, Math.round((dist / 35) * 60)) + ' mnt';
                renderPolyline([origin, destination]);
                showLandmarkRouteBar(destName, kmStr, minsStr, 'Navigasi Langsung', origin, destination);
            }

            function renderPolyline(coords) {
                if (activeLmPolyline) activeLmPolyline.setMap(null);
                if (directionsRenderer) directionsRenderer.set('directions', null);

                activeLmPolyline = new google.maps.Polyline({
                    path: coords,
                    strokeColor: '#059669',
                    strokeWeight: 5,
                    strokeOpacity: 0.9,
                    map: landmarkMap
                });

                const b = new google.maps.LatLngBounds();
                coords.forEach(pt => b.extend(pt));
                landmarkMap.fitBounds(b);
            }

            function showLandmarkRouteBar(destName, distStr, durStr, engineName, origin, dest) {
                const bar = document.getElementById('landmark-route-bar');
                const destEl = document.getElementById('landmark-route-destination');
                const statsEl = document.getElementById('landmark-route-stats');
                const badge = document.getElementById('landmark-route-engine-badge');
                const gmapsBtn = document.getElementById('btn-open-gmaps-lm');

                if (bar) bar.classList.remove('hidden');
                if (destEl) destEl.innerText = destName;
                if (statsEl) statsEl.innerText = `${distStr} · ${durStr}`;
                if (badge) badge.innerText = engineName;
                if (gmapsBtn) {
                    gmapsBtn.href = `https://www.google.com/maps/dir/?api=1&origin=${origin.lat},${origin.lng}&destination=${dest.lat},${dest.lng}&travelmode=driving`;
                }
            }

            function clearLandmarkRoute() {
                if (activeLmPolyline) activeLmPolyline.setMap(null);
                if (directionsRenderer) directionsRenderer.set('directions', null);
                const bar = document.getElementById('landmark-route-bar');
                if (bar) bar.classList.add('hidden');
            }

            function calcDist(lat1, lon1, lat2, lon2) {
                const R = 6371;
                const dLat = (lat2 - lat1) * Math.PI / 180;
                const dLon = (lon2 - lon1) * Math.PI / 180;
                const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
                          Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                          Math.sin(dLon/2) * Math.sin(dLon/2);
                return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
            }

            function openExternalGoogleMaps(lat, lon) {
                window.open(`https://www.google.com/maps/search/?api=1&query=${lat},${lon}`, '_blank');
            }

            function openExternalOpenStreetMap(lat, lon) {
                window.open(`https://www.openstreetmap.org/?mlat=${lat}&mlon=${lon}#map=16/${lat}/${lon}`, '_blank');
            }

            function addslashes(string) {
                return String(string).replace(/\\/g, '\\\\').replace(/'/g, "\\'").replace(/"/g, '\\"');
            }
        </script>
    @endpush
</x-app-layout>
