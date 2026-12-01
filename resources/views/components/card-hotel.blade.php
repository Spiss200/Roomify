@props([
    'hotel' => [],
    'landmarks' => [],
    'pageIndex' => 1,
    'selectedLandmark' => '',
    'searchQuery' => '',
])

@php
    $hotelId = $hotel['id'] ?? 'hotel';
    $hotelName = $hotel['nama'] ?? 'Hotel Medan';
    $hotelUrl = route('hotel.detail', ['id' => $hotelId]);
    $rawImg = $hotel['foto'] ?? '';
    $displayImg = (!empty($rawImg) && $rawImg !== '/images/placeholder.svg')
        ? (str_starts_with($rawImg, 'http') || str_starts_with($rawImg, '/') ? $rawImg : asset($rawImg))
        : asset('images/placeholder.svg');

    $stars = (int) ($hotel['bintang'] ?? $hotel['starRating'] ?? 0);
    $verifiedCount = (int) ($hotel['verified_reviews_count'] ?? 0);
    $dbRating = isset($hotel['db_rating']) && $hotel['db_rating'] !== null ? (float) $hotel['db_rating'] : null;
    $score = ($verifiedCount > 0 && $dbRating > 0)
        ? $dbRating
        : (float) ($hotel['reviewScore'] ?? $hotel['rating'] ?? 0);
    $cardPrice = (int) ($hotel['harga'] ?? $hotel['startPrice'] ?? 0);
    $lat = !empty($hotel['latitude']) ? (float) $hotel['latitude'] : null;
    $lng = !empty($hotel['longitude']) ? (float) $hotel['longitude'] : null;

    // Hitung jarak ke landmark RDF terdekat & landmark berjalan kaki kedua dari data controller
    $haversineM = function (float $lat1, float $lon1, float $lat2, float $lon2): int {
        $r = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
        return (int) round($r * 2 * atan2(sqrt($a), sqrt(1 - $a)));
    };
    $fmtDist = fn (int $m): string => $m < 1000 ? ($m . 'm') : (number_format($m / 1000, 1, ',', '.') . 'km');

    $rdfLandmarks = is_array($hotel['landmarks'] ?? null) ? array_values($hotel['landmarks']) : (!empty($hotel['landmarks']) ? [$hotel['landmarks']] : []);
    $primaryLmName = $rdfLandmarks[0] ?? null;
    $primaryBadgeText = $primaryLmName;
    $walkBadgeText = null;
    $primaryMeters = null;
    $selectedLandmarkMeters = null;

    if ($lat !== null && $lng !== null && !empty($landmarks)) {
        $computed = [];
        foreach ($landmarks as $lmItem) {
            $lmLat = isset($lmItem['lat']) ? (float) $lmItem['lat'] : null;
            $lmLon = isset($lmItem['lon']) ? (float) $lmItem['lon'] : null;
            $lmNm = $lmItem['nama'] ?? ($lmItem['name'] ?? null);
            if ($lmLat && $lmLon && $lmNm) {
                $m = $haversineM($lat, $lng, $lmLat, $lmLon);
                $computed[] = ['nama' => $lmNm, 'meters' => $m];
            }
        }
        usort($computed, fn ($a, $b) => $a['meters'] <=> $b['meters']);

        if (!empty($selectedLandmark)) {
            $selMatched = collect($computed)->first(fn ($c) => str_contains(mb_strtolower($c['nama']), mb_strtolower($selectedLandmark)) || str_contains(mb_strtolower($selectedLandmark), mb_strtolower($c['nama'])));
            if ($selMatched) {
                $selectedLandmarkMeters = $selMatched['meters'];
            }
        }

        if ($primaryLmName) {
            $matched = collect($computed)->first(fn ($c) => str_contains(mb_strtolower($c['nama']), mb_strtolower($primaryLmName)) || str_contains(mb_strtolower($primaryLmName), mb_strtolower($c['nama'])));
            if ($matched) {
                $primaryMeters = $matched['meters'];
                $shortName = \Illuminate\Support\Str::limit($primaryLmName, 18, '');
                $primaryBadgeText = $fmtDist($matched['meters']) . ' ' . $shortName;
            }
        } elseif (!empty($computed[0])) {
            $primaryLmName = $computed[0]['nama'];
            $primaryMeters = $computed[0]['meters'];
            $primaryBadgeText = $fmtDist($computed[0]['meters']) . ' ' . \Illuminate\Support\Str::limit($primaryLmName, 18, '');
        }

        // Badge kedua: waktu jalan kaki (estimasi ~80 m/menit) ke landmark kedua terdekat (atau landmark utama bila jarak <= 3 km)
        $walkTarget = null;
        foreach ($computed as $cand) {
            if ($primaryLmName && mb_strtolower($cand['nama']) === mb_strtolower($primaryLmName)) {
                continue;
            }
            $walkTarget = $cand;
            break;
        }
        if (!$walkTarget && !empty($computed[0])) {
            $walkTarget = $computed[0];
        }
        if ($walkTarget) {
            $mins = max(1, (int) round($walkTarget['meters'] / 80));
            $walkBadgeText = $mins . ' mnt ' . \Illuminate\Support\Str::limit($walkTarget['nama'], 16, '');
        }
    }

    // Semantic Match Score (0-100): Fasilitas Match (35) + Jarak Landmark (35) + Rating & Bintang (30)
    $hotelFacs = array_values($hotel['fasilitas'] ?? []);
    $hotelFacsLower = array_map(fn ($f) => mb_strtolower((string) $f), $hotelFacs);
    $wantedFacs = array_map(fn ($f) => mb_strtolower((string) $f), (array) request('facilities', []));
    $qLower = mb_strtolower((string) $searchQuery);
    foreach (['wifi' => 'wifi', 'kolam' => 'kolam renang', 'pool' => 'kolam renang', 'sarapan' => 'sarapan', 'breakfast' => 'sarapan', 'gym' => 'gym', 'fitness' => 'gym', 'parkir' => 'parkir', 'spa' => 'spa'] as $kw => $facNorm) {
        if ($qLower !== '' && str_contains($qLower, $kw) && !in_array($facNorm, $wantedFacs, true)) {
            $wantedFacs[] = $facNorm;
        }
    }

    if (count($wantedFacs) > 0) {
        $facMatchedCount = 0;
        foreach ($wantedFacs as $wf) {
            foreach ($hotelFacsLower as $hf) {
                if (str_contains($hf, $wf) || str_contains($wf, $hf)) {
                    $facMatchedCount++;
                    break;
                }
            }
        }
        $facPoints = (int) round(35 * ($facMatchedCount / count($wantedFacs)));
    } else {
        $facPoints = count($hotelFacs) > 0 ? min(35, max(14, (int) round((count($hotelFacs) / 5) * 35))) : 12;
    }

    $refMeters = $selectedLandmarkMeters ?? $primaryMeters;
    if ($refMeters === null) {
        $distPoints = 22;
    } elseif ($refMeters <= 500) {
        $distPoints = 35;
    } elseif ($refMeters <= 1500) {
        $distPoints = 30;
    } elseif ($refMeters <= 3000) {
        $distPoints = 24;
    } elseif ($refMeters <= 6000) {
        $distPoints = 18;
    } else {
        $distPoints = 12;
    }

    $ratingPoints = $score > 0
        ? (int) round((min(5.0, max(0.0, $score)) / 5.0) * 24 + (min(5, max(0, $stars)) / 5) * 6)
        : ($stars > 0 ? (int) round(14 + (min(5, $stars) / 5) * 10) : 18);

    $matchScore = max(55, min(99, $facPoints + $distPoints + $ratingPoints));
    $matchAccentClass = $matchScore >= 70 ? 'accent-emerald-600 dark:accent-emerald-500' : 'accent-amber-500';

    $src = $hotel['dataSource'] ?? 'google_maps';
    $srcBadge = match ($src) {
        'osm'             => ['OpenStreetMap', 'osm', 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/60 dark:text-sky-300 dark:border-sky-800', 'fa-globe'],
        'osm+google_maps' => ['OSM + Google', 'osm+google_maps', 'bg-teal-50 text-teal-700 border-teal-200 dark:bg-teal-950/60 dark:text-teal-300 dark:border-teal-800', 'fa-circle-check'],
        'osm+booking'     => ['Terverifikasi (Booking)', 'osm+booking', 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/60 dark:text-blue-300 dark:border-blue-800', 'fa-circle-check'],
        default           => ['Terverifikasi (Google)', 'google_maps', 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800', 'fa-circle-check'],
    };

    $wishPayload = [
        'id' => $hotelId,
        'nama' => $hotelName,
        'alamat' => $hotel['alamat'] ?? 'Medan, Sumatera Utara',
        'bintang' => $stars,
        'rating' => $score > 0 ? number_format($score, 1) : null,
        'harga' => $cardPrice,
        'foto' => $displayImg,
        'landmarks' => $rdfLandmarks,
        'fasilitas' => array_values($hotel['fasilitas'] ?? []),
        'primaryBadge' => $primaryBadgeText,
        'walkBadge' => $walkBadgeText,
        'matchScore' => $matchScore,
        'url' => $hotelUrl,
        'dataSource' => $srcBadge[0],
    ];

    $facIcons = [
        'WiFi'         => 'fa-wifi',
        'Kolam Renang' => 'fa-water-ladder',
        'AC'           => 'fa-snowflake',
        'Sarapan'      => 'fa-utensils',
        'Gym'          => 'fa-dumbbell',
        'Parkir'       => 'fa-square-parking',
        'Spa'          => 'fa-spa',
        'Restaurant'   => 'fa-utensils',
    ];
@endphp

<article
    typeof="roomify:Hotel schema:Hotel"
    about="https://roomify.example/ontology#{{ $hotelId }}"
    id="hotel-card-{{ $hotelId }}"
    data-lat="{{ $hotel['latitude'] ?? '' }}"
    data-lng="{{ $hotel['longitude'] ?? '' }}"
    data-hotel-id="{{ $hotelId }}"
    data-page="{{ $pageIndex }}"
    style="{{ $pageIndex > 1 ? 'display: none;' : '' }}"
    x-data="{
        imgLoaded: false,
        wished: false,
        compared: false,
        compareCount: 0,
        hotelData: @js($wishPayload),
        init() {
            this.syncWish();
            this.syncCompare();
            window.addEventListener('roomify:wishlist-updated', () => this.syncWish());
            window.addEventListener('roomify:compare-updated', () => this.syncCompare());
        },
        syncWish() {
            try {
                const list = JSON.parse(localStorage.getItem('roomify_wishlist') || '[]');
                this.wished = Array.isArray(list) && list.some(x => String(x.id) === String(this.hotelData.id));
            } catch (e) {
                this.wished = false;
            }
        },
        toggleWish() {
            try {
                let list = JSON.parse(localStorage.getItem('roomify_wishlist') || '[]');
                if (!Array.isArray(list)) list = [];
                const idx = list.findIndex(x => String(x.id) === String(this.hotelData.id));
                if (idx >= 0) {
                    list.splice(idx, 1);
                    this.wished = false;
                } else {
                    list.unshift(this.hotelData);
                    this.wished = true;
                }
                localStorage.setItem('roomify_wishlist', JSON.stringify(list));
                window.dispatchEvent(new CustomEvent('roomify:wishlist-updated', { detail: { count: list.length } }));
            } catch (e) {}
        },
        syncCompare() {
            try {
                const list = JSON.parse(localStorage.getItem('roomify_compare') || '[]');
                const arr = Array.isArray(list) ? list : [];
                this.compareCount = arr.length;
                this.compared = arr.some(x => String(x.id) === String(this.hotelData.id));
            } catch (e) {
                this.compareCount = 0;
                this.compared = false;
            }
        },
        toggleCompare() {
            try {
                let list = JSON.parse(localStorage.getItem('roomify_compare') || '[]');
                if (!Array.isArray(list)) list = [];
                const idx = list.findIndex(x => String(x.id) === String(this.hotelData.id));
                if (idx >= 0) {
                    list.splice(idx, 1);
                    this.compared = false;
                } else if (list.length < 3) {
                    list.push(this.hotelData);
                    this.compared = true;
                }
                this.compareCount = list.length;
                localStorage.setItem('roomify_compare', JSON.stringify(list));
                window.dispatchEvent(new CustomEvent('roomify:compare-updated', { detail: { items: list } }));
            } catch (e) {}
        }
    }"
    class="hotel-card relative bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-2xl overflow-hidden shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 motion-reduce:transition-none motion-reduce:transform-none flex flex-col group focus-within:ring-2 focus-within:ring-emerald-600 focus-within:ring-offset-2 dark:focus-within:ring-offset-gray-950"
>
    <!-- Hotel Photo with Skeleton Loading -->
    <div class="relative overflow-hidden aspect-[4/3] bg-gray-100 dark:bg-gray-800">

        <!-- Skeleton Placeholder before image loads -->
        <div x-show="!imgLoaded"
             aria-hidden="true"
             class="absolute inset-0 bg-gray-200 dark:bg-gray-800 animate-pulse motion-reduce:animate-none flex items-center justify-center">
            <i class="fa-solid fa-hotel text-3xl text-gray-400 dark:text-gray-600"></i>
        </div>

        <img src="{{ $displayImg }}"
             property="schema:image"
             alt="{{ $hotelName }} — {{ $hotel['alamat'] ?? 'Kota Medan' }}"
             loading="lazy"
             decoding="async"
             width="800"
             height="600"
             x-init="if ($el.complete && $el.naturalWidth > 0) imgLoaded = true"
             x-on:load="imgLoaded = true"
             x-on:error="imgLoaded = true; $el.src='{{ asset('images/placeholder.svg') }}'"
             :class="imgLoaded ? 'opacity-100' : 'opacity-0'"
             class="w-full h-full aspect-[4/3] object-cover transition-all duration-500 group-hover:scale-105 motion-reduce:transition-none motion-reduce:transform-none">

        <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-t from-navy-950/70 via-transparent to-black/20 pointer-events-none"></div>

        <!-- Top Left: Star & Rating Badges -->
        <div class="absolute top-3 left-3 flex items-center gap-1.5 pointer-events-none">
            @if($stars > 0)
                <span property="roomify:starRating schema:starRating"
                      class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold text-amber-300 bg-navy-900/85 backdrop-blur-sm shadow-sm">
                    <i class="fa-solid fa-star text-[10px]" aria-hidden="true"></i>
                    <span>{{ $stars }}</span>
                </span>
            @endif

            @if($score > 0)
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold text-white bg-emerald-600/95 backdrop-blur-sm shadow-sm">
                    <span class="text-amber-200" aria-hidden="true">★</span>
                    <span>{{ number_format($score, 1) }}</span>
                    @if($verifiedCount > 0)
                        <span class="text-emerald-100 font-normal">({{ $verifiedCount }})</span>
                    @endif
                </span>
            @endif

            @if($verifiedCount > 0)
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-semibold text-emerald-950 bg-emerald-200/95 backdrop-blur-sm shadow-sm">
                    <i class="fa-solid fa-circle-check text-emerald-800 text-[9px]" aria-hidden="true"></i>
                    <span>Verified stay</span>
                </span>
            @endif
        </div>

        <!-- Top Right: Wishlist Heart Button (localStorage) -->
        <button type="button"
                @click.stop.prevent="toggleWish()"
                :aria-pressed="wished.toString()"
                :aria-label="wished ? 'Hapus {{ addslashes($hotelName) }} dari wishlist' : 'Simpan {{ addslashes($hotelName) }} ke wishlist'"
                :class="wished ? 'bg-rose-600 text-white border-rose-500' : 'bg-white/95 dark:bg-gray-900/90 text-navy-900 dark:text-gray-200 border-white/60 dark:border-gray-700 hover:text-rose-600'"
                class="absolute top-3 right-3 z-10 w-9 h-9 rounded-full border backdrop-blur-sm shadow-sm flex items-center justify-center transition-all duration-150 motion-reduce:transition-none cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
            <i :class="wished ? 'fa-solid fa-heart' : 'fa-regular fa-heart'" class="text-sm" aria-hidden="true"></i>
        </button>

        <!-- Bottom Right: Map Action Buttons (Rute & Peta) -->
        @if(!empty($hotel['latitude']) && !empty($hotel['longitude']))
            <div class="absolute bottom-3 right-3 z-10 flex items-center gap-1.5">
                <button type="button"
                        onclick="event.stopPropagation(); startNavigationToHotel({{ $hotel['latitude'] }}, {{ $hotel['longitude'] }}, '{{ addslashes($hotelName) }}')"
                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-full text-[11px] font-semibold bg-white/95 hover:bg-emerald-600 hover:text-white text-emerald-700 dark:bg-gray-900/90 dark:text-emerald-300 shadow-sm transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-emerald-600">
                    <i class="fa-solid fa-diamond-turn-right text-[10px]" aria-hidden="true"></i>
                    <span>Rute</span>
                </button>
                <button type="button"
                        onclick="event.stopPropagation(); focusHotelOnMap('{{ $hotelId }}', {{ $hotel['latitude'] }}, {{ $hotel['longitude'] }})"
                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-full text-[11px] font-semibold bg-white/95 hover:bg-navy-900 hover:text-white text-navy-900 dark:bg-gray-900/90 dark:text-blue-300 shadow-sm transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-emerald-600">
                    <i class="fa-solid fa-location-dot text-[10px]" aria-hidden="true"></i>
                    <span>Peta</span>
                </button>
            </div>
        @endif
    </div>

    <!-- Card Body -->
    <div class="p-5 flex-1 flex flex-col">

        <!-- Provenance Badge & Compare Checkbox -->
        <div class="mb-2 flex items-center justify-between gap-2">
            <span property="roomify:dataSource"
                  content="{{ $srcBadge[1] }}"
                  class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full border {{ $srcBadge[2] }} inline-flex items-center gap-1 min-w-0 truncate">
                <i class="fa-solid {{ $srcBadge[3] }} text-[9px] shrink-0" aria-hidden="true"></i>
                <span class="truncate">{{ $srcBadge[0] }}</span>
            </span>

            <label @click.stop
                   :title="!compared && compareCount >= 3 ? 'Maksimal 3 hotel untuk dibandingkan' : 'Pilih untuk dibandingkan'"
                   :class="compared ? 'border-emerald-600 bg-emerald-50 dark:bg-emerald-950/70 text-emerald-800 dark:text-emerald-300' : 'border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800/80 text-gray-700 dark:text-gray-300 hover:border-emerald-500'"
                   class="relative z-10 shrink-0 inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border text-[11px] font-semibold cursor-pointer transition-colors motion-reduce:transition-none focus-within:ring-2 focus-within:ring-emerald-600">
                <input type="checkbox"
                       :checked="compared"
                       :disabled="!compared && compareCount >= 3"
                       @change="toggleCompare()"
                       aria-label="Bandingkan {{ $hotelName }}"
                       class="w-3.5 h-3.5 rounded border-gray-300 dark:border-gray-600 accent-emerald-600 dark:accent-emerald-500 disabled:opacity-40 cursor-pointer">
                <span>Bandingkan</span>
            </label>
        </div>

        <!-- Hotel Title (Stretched Link) -->
        <h3 property="rdfs:label schema:name"
            class="font-bold text-navy-900 dark:text-white text-base leading-snug mb-1.5 line-clamp-1 group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors">
            <a href="{{ $hotelUrl }}" class="after:absolute after:inset-0 focus:outline-none">
                {{ $hotelName }}
            </a>
        </h3>

        <!-- Address -->
        <p property="roomify:address schema:address"
           class="text-xs text-gray-600 dark:text-gray-400 flex items-start gap-1.5 mb-3">
            <i class="fa-solid fa-location-dot text-emerald-600 dark:text-emerald-400 mt-0.5 shrink-0" aria-hidden="true"></i>
            <span class="line-clamp-1">{{ $hotel['alamat'] ?? 'Medan, Sumatera Utara' }}</span>
        </p>

        <!-- RDF Landmark Distance Badges: Emerald & Blue -->
        @if($primaryBadgeText || $walkBadgeText)
            <div class="flex flex-wrap items-center gap-1.5 mb-3" rel="roomify:nearLandmark">
                @if($primaryBadgeText)
                    <span property="rdfs:label"
                          class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-800/70">
                        <span aria-hidden="true">📍</span>
                        <span>{{ $primaryBadgeText }}</span>
                    </span>
                @endif

                @if($walkBadgeText)
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-blue-50 dark:bg-blue-950/60 text-blue-800 dark:text-blue-300 border border-blue-200/80 dark:border-blue-800/70">
                        <span aria-hidden="true">🚶</span>
                        <span>{{ $walkBadgeText }}</span>
                    </span>
                @endif
            </div>
        @endif

        <!-- Facilities Chips -->
        @if(!empty($hotel['fasilitas']))
            <div class="flex flex-wrap gap-1.5 mb-3">
                @foreach(array_slice($hotel['fasilitas'], 0, 3) as $fac)
                    <span rel="roomify:hasFacility"
                          class="inline-flex items-center gap-1 bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-[11px] font-medium px-2.5 py-0.5 rounded-full">
                        <i class="fa-solid {{ $facIcons[$fac] ?? 'fa-check' }} text-emerald-600 dark:text-emerald-400 text-[9px]" aria-hidden="true"></i>
                        <span property="rdfs:label">{{ $fac }}</span>
                    </span>
                @endforeach
                @if(count($hotel['fasilitas']) > 3)
                    <span class="inline-flex items-center text-[11px] text-gray-500 dark:text-gray-400 font-medium px-2 py-0.5 bg-gray-50 dark:bg-gray-800/70 rounded-full">
                        +{{ count($hotel['fasilitas']) - 3 }}
                    </span>
                @endif
            </div>
        @endif

        <!-- Semantic Match Score Progress Bar -->
        <div class="mb-3 p-2.5 rounded-2xl bg-gray-50 dark:bg-gray-800/70 border border-gray-100 dark:border-gray-800">
            <div class="flex items-center justify-between gap-2 text-xs mb-1.5">
                <span id="match-label-{{ $hotelId }}" class="font-medium text-gray-700 dark:text-gray-200">
                    <strong class="font-bold text-emerald-700 dark:text-emerald-400">{{ $matchScore }}%</strong> cocok dengan pencarianmu
                </span>
                <span class="text-[10px] font-medium text-gray-500 dark:text-gray-400 shrink-0" title="Skor dihitung dari fasilitas, jarak landmark, dan rating">
                    Semantik
                </span>
            </div>
            <progress value="{{ $matchScore }}"
                      max="100"
                      aria-labelledby="match-label-{{ $hotelId }}"
                      class="w-full h-2 block {{ $matchAccentClass }}"></progress>
        </div>

        <!-- Distance Badge from User GPS -->
        <div class="dist-badge {{ !empty($hotel['jarak']) ? '' : 'hidden' }} mb-3 text-[11px] font-semibold text-emerald-800 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 px-2.5 py-1 rounded-full inline-flex items-center gap-1 self-start">
            <i class="fa-solid fa-location-crosshairs text-[10px]" aria-hidden="true"></i>
            <span class="dist-val">{{ $hotel['jarak'] ?? '' }}</span> dari lokasi Anda
        </div>

        <div class="flex-1"></div>

        <!-- Price + Visual CTA -->
        <footer class="pt-3.5 mt-2 border-t border-gray-100 dark:border-gray-800 flex items-end justify-between gap-2">
            <div>
                @if($cardPrice > 0)
                    <span class="text-[11px] text-gray-500 dark:text-gray-400 block">Mulai dari</span>
                    <div class="flex items-baseline gap-1">
                        <span property="roomify:startPrice"
                              content="{{ $cardPrice }}"
                              class="text-lg font-bold text-navy-900 dark:text-white">
                            Rp&nbsp;{{ number_format($cardPrice, 0, ',', '.') }}
                        </span>
                        <span class="text-[11px] text-gray-500 dark:text-gray-400">/malam</span>
                    </div>
                @else
                    <span class="text-[11px] text-gray-500 dark:text-gray-400 block">Tarif Kamar</span>
                    <span class="inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1 rounded-full bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300">
                        <i class="fa-solid fa-circle-info text-amber-500 text-[10px]" aria-hidden="true"></i>
                        <span>Lihat tarif</span>
                    </span>
                @endif
            </div>

            <span aria-hidden="true"
                  class="px-4 py-2 rounded-full bg-emerald-600 group-hover:bg-emerald-700 text-white font-semibold text-xs shadow-sm inline-flex items-center gap-1.5 transition-colors shrink-0">
                <span>Detail</span>
                <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
            </span>
        </footer>
    </div>
</article>
