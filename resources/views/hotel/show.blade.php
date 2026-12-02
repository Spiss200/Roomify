<x-app-layout nav-active="search">
    <x-slot name="title">{{ $hotel['nama'] ?? 'Detail Hotel' }} — Roomify</x-slot>
    <x-slot name="description">{{ \Illuminate\Support\Str::limit($hotel['deskripsi'] ?? 'Pesan kamar nyaman di ' . ($hotel['nama'] ?? 'Hotel') . ' Medan dengan Roomify.', 150) }}</x-slot>
    <x-slot name="ogImage">{{ asset($hotel['foto'] ?? 'images/placeholder.svg') }}</x-slot>

    @php
        $stars = (int) ($hotel['starRating'] ?? 0);
        $dbReviewCount = (int) ($reviewStats['count'] ?? (isset($verifiedReviews) ? $verifiedReviews->count() : 0));
        $dbAvgRating = isset($reviewStats['avg_rating']) && $reviewStats['avg_rating'] !== null
            ? (float) $reviewStats['avg_rating']
            : ($dbReviewCount > 0 ? (float) $verifiedReviews->avg('rating') : null);
        $ratingVal = ($dbReviewCount > 0 && $dbAvgRating > 0) ? $dbAvgRating : (float) ($hotel['rating'] ?? 0);
        $hasPrice = !empty($hotel['startPrice']) && (int) $hotel['startPrice'] > 0;
        $hasRooms = !empty($hotel['kamar']);
        $gallery = array_values($hotel['galeri'] ?? []);
        $mainPhoto = !empty($gallery[0]) ? asset($gallery[0]) : asset($hotel['foto'] ?? 'images/placeholder.svg');

        $cardPayload = [
            'id' => $id,
            'nama' => $hotel['nama'] ?? 'Hotel Medan',
            'alamat' => $hotel['alamat'] ?? 'Medan, Sumatera Utara',
            'bintang' => $stars,
            'rating' => $ratingVal > 0 ? number_format($ratingVal, 1) : null,
            'harga' => (int) ($hotel['startPrice'] ?? 0),
            'foto' => $mainPhoto,
            'landmarks' => array_values($hotel['landmarks'] ?? []),
            'fasilitas' => array_values($hotel['fasilitas'] ?? []),
            'primaryBadge' => $hotel['landmarks'][0] ?? null,
            'walkBadge' => $hotel['landmarks'][1] ?? null,
            'matchScore' => 92,
            'url' => route('hotel.detail', ['id' => $id]),
            'dataSource' => $hotel['dataSource'] ?? 'Terverifikasi',
        ];
    @endphp

    <div prefix="schema: https://schema.org/ roomify: https://roomify.example/ontology# rdfs: http://www.w3.org/2000/01/rdf-schema#"
         typeof="schema:Hotel roomify:Hotel"
         about="https://roomify.example/ontology#{{ $id }}"
         class="bg-gray-50 dark:bg-gray-950 min-h-screen">

        <!-- Breadcrumb Bar -->
        <div class="bg-white dark:bg-gray-900 border-b border-gray-100 dark:border-gray-800">
            <nav aria-label="Breadcrumb" class="w-[92%] max-w-[1536px] mx-auto py-3 flex items-center gap-2 text-xs text-gray-600 dark:text-gray-400">
                <a href="{{ url('/') }}" class="hover:text-emerald-700 dark:hover:text-emerald-400 transition-colors">Beranda</a>
                <i class="fa-solid fa-chevron-right text-[9px] text-gray-400" aria-hidden="true"></i>
                <a href="{{ url('/search') }}" class="hover:text-emerald-700 dark:hover:text-emerald-400 transition-colors">Cari Hotel</a>
                <i class="fa-solid fa-chevron-right text-[9px] text-gray-400" aria-hidden="true"></i>
                <span class="text-emerald-700 dark:text-emerald-400 font-semibold truncate max-w-[240px]">{{ $hotel['nama'] ?? 'Detail Hotel' }}</span>
            </nav>
        </div>

        <div class="w-[92%] max-w-[1536px] mx-auto py-6 sm:py-8 space-y-8">

            <!-- PHOTO GALLERY (Editorial Mosaic + Strip) -->
            @if(!empty($gallery))
                <section aria-label="Galeri foto hotel">
                    @if(count($gallery) >= 3)
                        <div class="grid grid-cols-1 lg:grid-cols-4 gap-3">
                            <!-- Main Hero Photo -->
                            <button type="button"
                                    onclick="openLightbox(currentPhotoIdx)"
                                    aria-label="Buka galeri {{ count($gallery) }} foto {{ $hotel['nama'] ?? 'hotel' }}"
                                    class="lg:col-span-3 relative aspect-[16/10] sm:aspect-[16/9] rounded-2xl overflow-hidden bg-gray-200 dark:bg-gray-800 shadow-sm group text-left cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                                <img id="foto-utama"
                                     src="{{ asset($gallery[0]) }}"
                                     property="schema:image"
                                     alt="{{ $hotel['nama'] ?? 'Hotel' }}"
                                     width="1200"
                                     height="750"
                                     fetchpriority="high"
                                     class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-[1.02] motion-reduce:transition-none motion-reduce:transform-none"
                                     onerror="this.src='{{ asset('images/placeholder.svg') }}'; this.onerror=null;">
                                <span aria-hidden="true" class="absolute inset-0 bg-gradient-to-t from-navy-950/55 via-transparent to-transparent pointer-events-none"></span>
                                <span aria-hidden="true"
                                      class="absolute bottom-4 right-4 bg-navy-950/75 group-hover:bg-navy-900 backdrop-blur-md text-white text-xs font-semibold px-4 py-2 rounded-full border border-white/20 inline-flex items-center gap-2 transition-colors motion-reduce:transition-none">
                                    <i class="fa-solid fa-images"></i>
                                    <span>Lihat {{ count($gallery) }} Foto</span>
                                </span>
                            </button>

                            <!-- Desktop Side Mosaic (2 previews) -->
                            <div class="hidden lg:grid grid-rows-2 gap-3">
                                @foreach(array_slice($gallery, 1, 2) as $sideIdx => $sidePhoto)
                                    <button type="button"
                                            onclick="openLightbox({{ $sideIdx + 1 }})"
                                            aria-label="Lihat foto {{ $sideIdx + 2 }} dari {{ count($gallery) }}"
                                            class="relative rounded-2xl overflow-hidden bg-gray-200 dark:bg-gray-800 group focus-visible:outline-2 focus-visible:outline-emerald-600">
                                        <img src="{{ asset($sidePhoto) }}"
                                             alt="{{ $hotel['nama'] ?? 'Hotel' }} foto {{ $sideIdx + 2 }}"
                                             loading="lazy"
                                             width="400"
                                             height="300"
                                             class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105 motion-reduce:transition-none motion-reduce:transform-none"
                                             onerror="this.src='{{ asset('images/placeholder.svg') }}'; this.onerror=null;">
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <button type="button"
                                onclick="openLightbox(0)"
                                aria-label="Perbesar galeri {{ count($gallery) }} foto {{ $hotel['nama'] ?? 'hotel' }}"
                                class="w-full relative aspect-[16/9] max-h-[480px] rounded-2xl overflow-hidden bg-gray-200 dark:bg-gray-800 shadow-sm cursor-pointer group text-left block focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                            <img id="foto-utama"
                                 src="{{ asset($gallery[0]) }}"
                                 property="schema:image"
                                 alt="{{ $hotel['nama'] ?? 'Hotel' }}"
                                 width="1200"
                                 height="675"
                                 fetchpriority="high"
                                 class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-[1.02] motion-reduce:transition-none motion-reduce:transform-none"
                                 onerror="this.src='{{ asset('images/placeholder.svg') }}'; this.onerror=null;">
                            <span aria-hidden="true" class="absolute inset-0 bg-gradient-to-t from-navy-950/50 via-transparent to-transparent pointer-events-none"></span>
                            <span aria-hidden="true"
                                  class="absolute bottom-4 right-4 bg-navy-950/75 group-hover:bg-navy-900 backdrop-blur-md text-white text-xs font-semibold px-4 py-2 rounded-full border border-white/20 inline-flex items-center gap-2 transition-colors motion-reduce:transition-none">
                                <i class="fa-solid fa-expand"></i>
                                <span>Perbesar ({{ count($gallery) }} Foto)</span>
                            </span>
                        </button>
                    @endif

                    <!-- Thumbnail Strip -->
                    @if(count($gallery) > 1)
                        <div class="flex gap-2.5 mt-3 overflow-x-auto pb-1">
                            @foreach($gallery as $gi => $g)
                                <button type="button"
                                        onclick="switchPhoto('{{ asset($g) }}', {{ $gi }})"
                                        aria-label="Pilih foto {{ $gi + 1 }}"
                                        class="shrink-0 rounded-xl overflow-hidden border-2 transition-all motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-emerald-600 {{ $gi === 0 ? 'border-emerald-600 ring-2 ring-emerald-500/30' : 'border-transparent hover:border-emerald-400' }}"
                                        id="thumb-wrap-{{ $gi }}">
                                    <img src="{{ asset($g) }}"
                                         alt="Thumbnail {{ $gi + 1 }}"
                                         loading="lazy"
                                         width="112"
                                         height="80"
                                         id="thumb-{{ $gi }}"
                                         class="h-16 w-24 sm:h-20 sm:w-28 object-cover"
                                         onerror="this.src='{{ asset('images/placeholder.svg') }}'; this.onerror=null;">
                                </button>
                            @endforeach
                        </div>
                    @endif
                </section>
            @else
                <div class="rounded-2xl h-72 sm:h-96 bg-gradient-to-br from-navy-900 via-navy-800 to-emerald-900 flex items-center justify-center shadow-sm">
                    <div class="text-center text-gray-300">
                        <i class="fa-solid fa-hotel text-5xl mb-3 text-emerald-400" aria-hidden="true"></i>
                        <p class="font-semibold text-sm">Foto hotel belum tersedia</p>
                    </div>
                </div>
            @endif

            <!-- HOTEL HEADER CARD -->
            <section aria-labelledby="hotel-title"
                     x-data="{
                         wished: false,
                         compared: false,
                         compareCount: 0,
                         payload: @js($cardPayload),
                         init() {
                             this.sync();
                             window.addEventListener('roomify:wishlist-updated', () => this.sync());
                             window.addEventListener('roomify:compare-updated', () => this.sync());
                         },
                         sync() {
                             try {
                                 const w = JSON.parse(localStorage.getItem('roomify_wishlist') || '[]');
                                 this.wished = Array.isArray(w) && w.some(x => String(x.id) === String(this.payload.id));
                                 const c = JSON.parse(localStorage.getItem('roomify_compare') || '[]');
                                 const arr = Array.isArray(c) ? c : [];
                                 this.compareCount = arr.length;
                                 this.compared = arr.some(x => String(x.id) === String(this.payload.id));
                             } catch (e) {}
                         },
                         toggleWish() {
                             try {
                                 let list = JSON.parse(localStorage.getItem('roomify_wishlist') || '[]');
                                 if (!Array.isArray(list)) list = [];
                                 const idx = list.findIndex(x => String(x.id) === String(this.payload.id));
                                 if (idx >= 0) { list.splice(idx, 1); this.wished = false; }
                                 else { list.unshift(this.payload); this.wished = true; }
                                 localStorage.setItem('roomify_wishlist', JSON.stringify(list));
                                 window.dispatchEvent(new CustomEvent('roomify:wishlist-updated', { detail: { count: list.length } }));
                             } catch (e) {}
                         },
                         toggleCompare() {
                             try {
                                 let list = JSON.parse(localStorage.getItem('roomify_compare') || '[]');
                                 if (!Array.isArray(list)) list = [];
                                 const idx = list.findIndex(x => String(x.id) === String(this.payload.id));
                                 if (idx >= 0) { list.splice(idx, 1); this.compared = false; }
                                 else if (list.length < 3) { list.push(this.payload); this.compared = true; }
                                 this.compareCount = list.length;
                                 localStorage.setItem('roomify_compare', JSON.stringify(list));
                                 window.dispatchEvent(new CustomEvent('roomify:compare-updated', { detail: { items: list } }));
                             } catch (e) {}
                         }
                     }"
                     class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800 p-6 sm:p-8">

                <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-5">
                    <!-- Left: Identity -->
                    <div class="flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2 mb-3">
                            <div class="flex items-center gap-0.5" aria-label="Hotel bintang {{ $stars }}">
                                @for($s = 1; $s <= 5; $s++)
                                    <i class="fa-solid fa-star text-xs {{ $s <= $stars ? 'text-amber-500' : 'text-gray-300 dark:text-gray-700' }}" aria-hidden="true"></i>
                                @endfor
                            </div>
                            <span class="text-xs font-semibold text-amber-800 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/60 border border-amber-200 dark:border-amber-800 px-2.5 py-0.5 rounded-full"
                                  property="roomify:starRating schema:starRating" content="{{ $stars }}">
                                {{ $stars ?: '-' }} Bintang
                            </span>

                            @if($ratingVal > 0)
                                @php
                                    $badgeClass = $ratingVal >= 4.5 ? 'bg-emerald-700' : ($ratingVal >= 3.5 ? 'bg-navy-800' : 'bg-amber-700');
                                    $badgeLabel = $ratingVal >= 4.5 ? 'Luar Biasa' : ($ratingVal >= 3.5 ? 'Bagus' : 'Cukup');
                                @endphp
                                <span class="inline-flex items-center gap-1.5 text-white text-xs font-semibold px-3 py-0.5 rounded-full {{ $badgeClass }}">
                                    <i class="fa-solid fa-thumbs-up text-[10px]" aria-hidden="true"></i>
                                    <span>{{ $badgeLabel }} {{ number_format($ratingVal, 1) }}</span>
                                </span>
                            @endif

                            @php
                                $hotelReviewCount = (int) preg_replace('/\D/', '', (string) ($hotel['jumlahReview'] ?? '0'));
                                $displayReviewCount = $dbReviewCount > 0 ? $dbReviewCount : $hotelReviewCount;
                            @endphp
                            @if($displayReviewCount > 0)
                                <span class="text-xs text-gray-600 dark:text-gray-400 font-medium inline-flex items-center gap-1">
                                    <i class="fa-regular fa-comment-dots" aria-hidden="true"></i>
                                    <span>{{ $displayReviewCount }} ulasan</span>
                                </span>
                            @endif
                            @if($dbReviewCount > 0)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/70 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                    <i class="fa-solid fa-circle-check text-[10px]" aria-hidden="true"></i>
                                    <span>Verified stay</span>
                                </span>
                            @endif
                        </div>

                        <h1 id="hotel-title" property="rdfs:label schema:name"
                            class="font-serif text-3xl sm:text-4xl lg:text-5xl font-normal text-navy-900 dark:text-white tracking-tight leading-tight mb-2.5">
                            {{ $hotel['nama'] ?? '' }}
                        </h1>

                        <p property="roomify:address schema:address" class="text-gray-600 dark:text-gray-300 text-sm flex items-start gap-2">
                            <i class="fa-solid fa-location-dot text-emerald-600 dark:text-emerald-400 mt-1 shrink-0" aria-hidden="true"></i>
                            <span>{{ $hotel['alamat'] ?? 'Medan, Sumatera Utara' }}</span>
                        </p>
                    </div>

                    <!-- Right: Action Buttons -->
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <button type="button"
                                @click="toggleWish()"
                                :aria-pressed="wished.toString()"
                                :class="wished ? 'bg-rose-600 text-white border-rose-600' : 'bg-gray-50 dark:bg-gray-800 text-navy-900 dark:text-gray-200 border-gray-200 dark:border-gray-700 hover:border-rose-400'"
                                class="inline-flex items-center gap-1.5 text-xs font-semibold border px-3.5 py-2 rounded-full transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-emerald-600">
                            <i :class="wished ? 'fa-solid fa-heart' : 'fa-regular fa-heart'" aria-hidden="true"></i>
                            <span x-text="wished ? 'Tersimpan' : 'Simpan'"></span>
                        </button>

                        <button type="button"
                                @click="toggleCompare()"
                                :disabled="!compared && compareCount >= 3"
                                :aria-pressed="compared.toString()"
                                :class="compared ? 'bg-emerald-700 text-white border-emerald-700' : 'bg-gray-50 dark:bg-gray-800 text-navy-900 dark:text-gray-200 border-gray-200 dark:border-gray-700 hover:border-emerald-500'"
                                class="inline-flex items-center gap-1.5 text-xs font-semibold border px-3.5 py-2 rounded-full transition-colors motion-reduce:transition-none disabled:opacity-45 focus-visible:outline-2 focus-visible:outline-emerald-600">
                            <i class="fa-solid fa-scale-balanced text-[11px]" aria-hidden="true"></i>
                            <span x-text="compared ? 'Dibandingkan' : 'Bandingkan'"></span>
                        </button>

                        <button type="button"
                                onclick="shareHotel()"
                                class="inline-flex items-center gap-1.5 text-xs font-semibold text-navy-900 dark:text-gray-200 bg-gray-50 dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-700 border border-gray-200 dark:border-gray-700 px-3.5 py-2 rounded-full transition-colors focus-visible:outline-2 focus-visible:outline-emerald-600">
                            <i class="fa-solid fa-share-nodes text-emerald-600 dark:text-emerald-400" aria-hidden="true"></i>
                            <span>Bagikan</span>
                        </button>

                        <button type="button"
                                onclick="openRdfModal()"
                                class="inline-flex items-center gap-1.5 text-xs font-semibold text-navy-900 dark:text-gray-200 bg-gray-50 dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-700 border border-gray-200 dark:border-gray-700 px-3.5 py-2 rounded-full transition-colors focus-visible:outline-2 focus-visible:outline-emerald-600">
                            <i class="fa-solid fa-code text-emerald-600 dark:text-emerald-400" aria-hidden="true"></i>
                            <span>Metadata RDF</span>
                        </button>
                    </div>
                </div>

                <!-- Price Highlight Bar -->
                <div class="mt-6 pt-5 border-t border-gray-100 dark:border-gray-800 flex flex-wrap items-center gap-3">
                    @if($hasPrice)
                        <div class="flex items-baseline gap-2">
                            <span class="text-gray-600 dark:text-gray-400 text-xs font-medium uppercase tracking-wider">Mulai dari</span>
                            <span class="font-serif text-3xl sm:text-4xl text-navy-900 dark:text-white" property="roomify:startPrice" content="{{ $hotel['startPrice'] }}">
                                Rp {{ number_format((int) $hotel['startPrice'], 0, ',', '.') }}
                            </span>
                            <span class="text-gray-600 dark:text-gray-400 text-xs">/ malam</span>
                        </div>
                        <span class="inline-flex items-center gap-1.5 text-xs text-emerald-800 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 px-3 py-1 rounded-full font-semibold">
                            <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full motion-safe:animate-pulse" aria-hidden="true"></span>
                            <span>Tersedia</span>
                        </span>
                        @if(\App\Services\FusekiClient::isFallbackActive())
                            <span class="inline-flex items-center gap-1.5 text-xs text-amber-800 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/60 border border-amber-200 dark:border-amber-800 px-3 py-1 rounded-full font-semibold">
                                <i class="fa-solid fa-database text-[10px]" aria-hidden="true"></i>
                                <span>data cadangan</span>
                            </span>
                        @endif
                        @if($hasRooms)
                            <button type="button" onclick="scrollToBooking()"
                                    class="ml-auto px-6 py-2.5 rounded-full bg-emerald-700 hover:bg-emerald-800 text-white text-xs sm:text-sm font-semibold shadow-sm transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                                <i class="fa-solid fa-calendar-check mr-1.5" aria-hidden="true"></i>Pesan Sekarang
                            </button>
                        @else
                            <button type="button" disabled
                                    class="ml-auto bg-gray-200 dark:bg-gray-800 text-gray-500 dark:text-gray-400 text-xs font-semibold px-5 py-2.5 rounded-full cursor-not-allowed">
                                Kamar Belum Tersedia
                            </button>
                        @endif
                    @else
                        <div>
                            <span class="text-gray-500 dark:text-gray-400 text-[11px] block uppercase font-semibold">Tarif Kamar</span>
                            <span class="text-base font-bold text-navy-900 dark:text-white">Harga belum tersedia</span>
                        </div>
                        <span class="text-xs text-sky-800 dark:text-sky-300 bg-sky-50 dark:bg-sky-950/60 border border-sky-200 dark:border-sky-800 px-3 py-1 rounded-full font-semibold">
                            Sumber OpenStreetMap
                        </span>
                        <button type="button" disabled
                                class="ml-auto bg-gray-200 dark:bg-gray-800 text-gray-500 dark:text-gray-400 text-xs font-semibold px-5 py-2.5 rounded-full cursor-not-allowed">
                            Pemesanan Online Belum Tersedia
                        </button>
                    @endif
                </div>
            </section>

            <!-- TWO-COLUMN MAIN CONTENT -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 lg:gap-8">

                <!-- LEFT COLUMN -->
                <div class="lg:col-span-2 space-y-6">

                    <!-- Description -->
                    <section aria-labelledby="desc-heading"
                             class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800 p-6">
                        <div class="flex items-center gap-2.5 mb-4">
                            <span class="h-px w-5 bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>
                            <h2 id="desc-heading" class="font-serif text-2xl text-navy-900 dark:text-white">Deskripsi Hotel</h2>
                        </div>
                        <div id="desc-text"
                             class="line-clamp-4 text-gray-700 dark:text-gray-300 leading-relaxed text-sm"
                             property="roomify:description schema:description">
                            {{ $hotel['deskripsi'] ?? 'Deskripsi belum tersedia untuk hotel ini. Silakan hubungi kami untuk informasi lebih lanjut.' }}
                        </div>
                        @if(strlen($hotel['deskripsi'] ?? '') > 300)
                            <button id="desc-toggle" type="button" onclick="toggleDesc()"
                                    class="mt-3 text-emerald-700 dark:text-emerald-400 text-xs font-semibold hover:underline inline-flex items-center gap-1.5 focus-visible:outline-2 focus-visible:outline-emerald-600 rounded">
                                <span id="desc-toggle-txt">Baca selengkapnya</span>
                                <i class="fa-solid fa-chevron-down text-[10px] transition-transform motion-reduce:transition-none" id="desc-toggle-icon" aria-hidden="true"></i>
                            </button>
                        @endif
                    </section>

                    <!-- Facilities -->
                    <section aria-labelledby="fac-heading"
                             class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800 p-6">
                        <div class="flex items-center gap-2.5 mb-4">
                            <span class="h-px w-5 bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>
                            <h2 id="fac-heading" class="font-serif text-2xl text-navy-900 dark:text-white">Fasilitas Utama</h2>
                        </div>
                        @if(!empty($hotel['fasilitas']))
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                                @foreach($hotel['fasilitas'] as $fasilitas)
                                    @php
                                        $fl = strtolower($fasilitas);
                                        $icon = 'fa-circle-check';
                                        if(str_contains($fl,'wifi') || str_contains($fl,'wi-fi') || str_contains($fl,'internet')) $icon = 'fa-wifi';
                                        elseif(str_contains($fl,'kolam') || str_contains($fl,'renang') || str_contains($fl,'pool')) $icon = 'fa-water-ladder';
                                        elseif(str_contains($fl,'ac') || str_contains($fl,'air condition') || str_contains($fl,'dingin')) $icon = 'fa-snowflake';
                                        elseif(str_contains($fl,'sarapan') || str_contains($fl,'breakfast') || str_contains($fl,'makan')) $icon = 'fa-mug-saucer';
                                        elseif(str_contains($fl,'gym') || str_contains($fl,'fitness') || str_contains($fl,'olahraga')) $icon = 'fa-dumbbell';
                                        elseif(str_contains($fl,'parkir') || str_contains($fl,'parking')) $icon = 'fa-square-parking';
                                        elseif(str_contains($fl,'spa') || str_contains($fl,'pijat') || str_contains($fl,'massage')) $icon = 'fa-spa';
                                        elseif(str_contains($fl,'restoran') || str_contains($fl,'restaurant') || str_contains($fl,'food')) $icon = 'fa-utensils';
                                        elseif(str_contains($fl,'lift') || str_contains($fl,'elevator')) $icon = 'fa-elevator';
                                        elseif(str_contains($fl,'laundry') || str_contains($fl,'cuci')) $icon = 'fa-shirt';
                                        elseif(str_contains($fl,'tv') || str_contains($fl,'televisi')) $icon = 'fa-tv';
                                        elseif(str_contains($fl,'minibar') || str_contains($fl,'bar') || str_contains($fl,'café') || str_contains($fl,'cafe')) $icon = 'fa-mug-hot';
                                    @endphp
                                    <span rel="roomify:hasFacility"
                                          class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl bg-gray-50 dark:bg-gray-800/80 border border-gray-100 dark:border-gray-800 text-xs font-semibold text-navy-900 dark:text-gray-200">
                                        <i class="fa-solid {{ $icon }} text-emerald-600 dark:text-emerald-400 shrink-0" aria-hidden="true"></i>
                                        <span property="rdfs:label" class="truncate">{{ $fasilitas }}</span>
                                    </span>
                                @endforeach
                            </div>
                        @else
                            <div class="text-center py-8 text-gray-500 dark:text-gray-400">
                                <i class="fa-solid fa-circle-info text-2xl mb-2" aria-hidden="true"></i>
                                <p class="text-sm">Fasilitas tidak tercantum.</p>
                            </div>
                        @endif
                    </section>

                    <!-- Room Types (Bagian Kamar Hotel) -->
                    <section aria-labelledby="rooms-heading"
                             class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800 p-6">
                        <div class="flex items-center justify-between gap-2 mb-5">
                            <div class="flex items-center gap-2.5">
                                <span class="h-px w-5 bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>
                                <h2 id="rooms-heading" class="font-serif text-2xl text-navy-900 dark:text-white">Tipe Kamar Tersedia</h2>
                            </div>
                            @if($hasRooms)
                                <span class="text-xs font-semibold text-emerald-700 dark:text-emerald-400">{{ count($hotel['kamar']) }} pilihan kamar</span>
                            @endif
                        </div>

                        @if($hasRooms)
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                @foreach($hotel['kamar'] as $kamar)
                                    <article rel="roomify:hasRoom" typeof="roomify:Room schema:HotelRoom"
                                             class="bg-gray-50 dark:bg-gray-800/70 border border-gray-100 dark:border-gray-800 rounded-2xl p-5 hover:border-emerald-400 dark:hover:border-emerald-600 hover:shadow-md transition-all motion-reduce:transition-none flex flex-col justify-between">
                                        <div>
                                            <div class="flex items-start justify-between gap-2 mb-3">
                                                <div class="w-10 h-10 rounded-full bg-emerald-50 dark:bg-emerald-950/70 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-400 flex items-center justify-center">
                                                    <i class="fa-solid fa-bed" aria-hidden="true"></i>
                                                </div>
                                                <span class="text-[11px] font-semibold text-emerald-800 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/70 border border-emerald-200 dark:border-emerald-800 px-2.5 py-0.5 rounded-full">
                                                    Tersedia
                                                </span>
                                            </div>

                                            <h3 property="roomify:roomType" class="font-bold text-base text-navy-900 dark:text-white mb-1">{{ $kamar['tipe'] }}</h3>
                                            <p class="text-xs text-gray-600 dark:text-gray-400 flex items-center gap-1.5 mb-3">
                                                <i class="fa-solid fa-user-group text-emerald-600 dark:text-emerald-400" aria-hidden="true"></i>
                                                Kapasitas: <span property="roomify:maxGuests" class="font-semibold text-navy-900 dark:text-gray-200">{{ $kamar['kapasitas'] }}</span> tamu
                                            </p>

                                            <div class="flex flex-wrap gap-1.5 mb-4">
                                                <span class="text-[11px] bg-white dark:bg-gray-900 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-gray-700 px-2.5 py-0.5 rounded-full">AC</span>
                                                <span class="text-[11px] bg-white dark:bg-gray-900 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-gray-700 px-2.5 py-0.5 rounded-full">WiFi</span>
                                                <span class="text-[11px] bg-white dark:bg-gray-900 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-gray-700 px-2.5 py-0.5 rounded-full">TV</span>
                                            </div>
                                        </div>

                                        <footer class="pt-3 border-t border-gray-200/80 dark:border-gray-700 flex items-center justify-between gap-2">
                                            <div>
                                                <span class="font-serif text-xl text-navy-900 dark:text-white" property="roomify:pricePerNight">
                                                    Rp {{ number_format((int) $kamar['harga'], 0, ',', '.') }}
                                                </span>
                                                <span class="text-xs text-gray-500 dark:text-gray-400">/malam</span>
                                            </div>
                                            <a href="{{ route('booking.form', ['id' => $id]) }}?room={{ urlencode($kamar['tipe']) }}&checkin={{ request('checkin','') }}&checkout={{ request('checkout','') }}"
                                               class="px-4 py-2 rounded-full bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold shadow-sm transition-colors focus-visible:outline-2 focus-visible:outline-emerald-600">
                                                Pilih Kamar
                                            </a>
                                        </footer>
                                    </article>
                                @endforeach
                            </div>
                        @else
                            <div class="rounded-2xl p-6 sm:p-8 text-center border border-dashed border-amber-300 dark:border-amber-800 bg-amber-50/70 dark:bg-amber-950/30">
                                <div class="w-12 h-12 rounded-full bg-amber-100 dark:bg-amber-900/50 text-amber-700 dark:text-amber-300 flex items-center justify-center mx-auto mb-3">
                                    <i class="fa-solid fa-triangle-exclamation text-lg" aria-hidden="true"></i>
                                </div>
                                <h3 class="font-bold text-navy-900 dark:text-white text-base mb-1">Data Kamar Belum Tersedia</h3>
                                <p class="text-xs text-gray-600 dark:text-gray-300 max-w-md mx-auto leading-relaxed">
                                    Data kamar belum tersedia untuk reservasi online instan (sumber direktori OpenStreetMap). Silakan hubungi langsung resepsionis properti untuk tarif terkini.
                                </p>
                            </div>
                        @endif
                    </section>

                    <!-- Interactive Google Maps & Street View -->
                    <section data-reveal aria-labelledby="map-heading"
                             class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800 p-6 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <span class="h-px w-5 bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>
                                <h2 id="map-heading" class="font-serif text-2xl text-navy-900 dark:text-white">Lokasi &amp; Navigasi Hotel</h2>
                            </div>
                            <div class="flex gap-2">
                                <button id="sv-btn-map" type="button" onclick="switchToMap()"
                                        class="px-3.5 py-1.5 rounded-full text-xs font-semibold bg-emerald-700 text-white border border-emerald-700 transition-colors">
                                    <i class="fa-solid fa-map mr-1" aria-hidden="true"></i>Peta
                                </button>
                                <button id="sv-btn-street" type="button" onclick="switchToStreetView()"
                                        class="px-3.5 py-1.5 rounded-full text-xs font-semibold bg-gray-100 dark:bg-gray-800 text-navy-900 dark:text-gray-200 border border-gray-200 dark:border-gray-700 hover:border-emerald-500 transition-colors">
                                    <i class="fa-solid fa-street-view mr-1" aria-hidden="true"></i>Street View
                                </button>
                            </div>
                        </div>

                        <!-- Live Route Controls -->
                        <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-800/80 border border-gray-100 dark:border-gray-800 space-y-3">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full bg-navy-900 dark:bg-emerald-700 text-white flex items-center justify-center text-sm shrink-0">
                                        <i class="fa-solid fa-route" aria-hidden="true"></i>
                                    </div>
                                    <div>
                                        <h3 class="text-xs font-bold text-navy-900 dark:text-white uppercase tracking-wider">Navigasi Rute Langsung</h3>
                                        <p class="text-[11px] text-gray-600 dark:text-gray-400">Hitung jarak &amp; waktu tempuh dari posisi Anda atau titik populer Medan</p>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2">
                                    <button type="button"
                                            id="btn-my-loc"
                                            onclick="calculateRouteFromCurrentLocation()"
                                            class="px-4 py-2 rounded-full bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 transition-colors">
                                        <i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i>
                                        <span>Dari Posisi Saya</span>
                                    </button>
                                    <label for="travel-mode-select" class="sr-only">Moda transportasi</label>
                                    <select id="travel-mode-select" onchange="onTravelModeChanged()"
                                            class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-navy-900 dark:text-gray-100 text-xs font-semibold rounded-full px-3.5 py-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                                        <option value="DRIVING">Berkendara</option>
                                        <option value="WALKING">Jalan Kaki</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Preset Starting Points -->
                            <div class="pt-3 border-t border-gray-200/80 dark:border-gray-700 flex flex-wrap items-center gap-2 text-xs">
                                <span class="text-gray-600 dark:text-gray-400 text-[11px] font-medium">Titik awal cepat:</span>
                                <button type="button" onclick="calculateRouteFromCoords(3.5928, 98.6748, 'Stasiun Kereta Api Medan (KM 0)')"
                                        class="px-3 py-1 rounded-full bg-white dark:bg-gray-900 hover:border-emerald-500 border border-gray-200 dark:border-gray-700 text-navy-900 dark:text-gray-200 font-medium text-[11px] transition-colors">
                                    Stasiun Medan (KM 0)
                                </button>
                                <button type="button" onclick="calculateRouteFromCoords(3.5995, 98.8330, 'Bandara Internasional Kualanamu')"
                                        class="px-3 py-1 rounded-full bg-white dark:bg-gray-900 hover:border-emerald-500 border border-gray-200 dark:border-gray-700 text-navy-900 dark:text-gray-200 font-medium text-[11px] transition-colors">
                                    Bandara Kualanamu
                                </button>
                                <button type="button" onclick="calculateRouteFromCoords(3.5793, 98.6820, 'Istana Maimun')"
                                        class="px-3 py-1 rounded-full bg-white dark:bg-gray-900 hover:border-emerald-500 border border-gray-200 dark:border-gray-700 text-navy-900 dark:text-gray-200 font-medium text-[11px] transition-colors">
                                    Istana Maimun
                                </button>
                                <button type="button" onclick="calculateRouteFromCoords(3.5857, 98.6722, 'Sun Plaza Medan')"
                                        class="px-3 py-1 rounded-full bg-white dark:bg-gray-900 hover:border-emerald-500 border border-gray-200 dark:border-gray-700 text-navy-900 dark:text-gray-200 font-medium text-[11px] transition-colors">
                                    Sun Plaza
                                </button>
                            </div>

                            <!-- Route Result Banner -->
                            <div id="route-result-banner" class="hidden p-3.5 rounded-xl bg-white dark:bg-gray-900 border border-emerald-200 dark:border-emerald-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <span class="w-8 h-8 rounded-full bg-emerald-600 text-white flex items-center justify-center text-xs shrink-0" aria-hidden="true">
                                        <i class="fa-solid fa-diamond-turn-right"></i>
                                    </span>
                                    <div>
                                        <p id="route-summary-text" class="text-xs font-bold text-navy-900 dark:text-white"></p>
                                        <p id="route-origin-text" class="text-[11px] text-gray-600 dark:text-gray-400 mt-0.5"></p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button type="button" onclick="toggleHotelRouteSteps()"
                                            class="px-3.5 py-1.5 rounded-full bg-navy-900 hover:bg-navy-800 text-white text-xs font-semibold transition-colors inline-flex items-center gap-1.5">
                                        <i class="fa-solid fa-list-ol" aria-hidden="true"></i>
                                        <span id="hotel-steps-btn-label">Petunjuk Belokan</span>
                                    </button>
                                    <a id="btn-open-gmaps-nav" href="#" target="_blank" rel="noopener noreferrer"
                                       class="px-3.5 py-1.5 rounded-full bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px]" aria-hidden="true"></i>
                                        <span>Google Maps</span>
                                    </a>
                                </div>
                            </div>

                            <!-- Turn-by-Turn Drawer -->
                            <div id="hotel-steps-drawer" class="hidden max-h-56 overflow-y-auto p-3.5 rounded-xl bg-navy-950 text-gray-200 text-xs border border-gray-800 space-y-2">
                                <div class="flex items-center justify-between pb-2 border-b border-gray-800 font-semibold text-white">
                                    <span class="flex items-center gap-2">
                                        <i class="fa-solid fa-route text-emerald-400" aria-hidden="true"></i>
                                        <span>Petunjuk Belokan Navigasi</span>
                                    </span>
                                    <span id="hotel-steps-count" class="text-[11px] text-gray-400">0 Belokan</span>
                                </div>
                                <div id="hotel-steps-list" class="space-y-1.5 text-[11px]"></div>
                            </div>
                        </div>

                        <div id="hotel-map" class="w-full h-[380px] sm:h-[420px] rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden bg-gray-100 dark:bg-gray-800"></div>
                        <div id="hotel-sv" class="hidden w-full h-[380px] sm:h-[420px] rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden bg-gray-100 dark:bg-gray-800"></div>

                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-gray-600 dark:text-gray-400">
                            <span class="inline-flex items-center gap-1.5">
                                <i class="fa-solid fa-location-dot text-emerald-600 dark:text-emerald-400" aria-hidden="true"></i>
                                <span property="roomify:address">{{ $hotel['alamat'] ?? 'Medan, Sumatera Utara' }}</span>
                            </span>
                            <a href="https://maps.google.com/?q={{ urlencode($hotel['alamat'] ?? 'Medan') }}" target="_blank" rel="noopener noreferrer"
                               class="text-emerald-700 dark:text-emerald-400 hover:underline font-semibold inline-flex items-center gap-1">
                                <i class="fa-solid fa-external-link text-[10px]" aria-hidden="true"></i> Buka di Google Maps
                            </a>
                        </div>
                    </section>

                    <!-- Nearby RDF Landmarks -->
                    <section aria-labelledby="nearby-rdf-heading"
                             class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800 p-6">
                        <div class="flex items-center gap-2.5 mb-4">
                            <span class="h-px w-5 bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>
                            <h2 id="nearby-rdf-heading" class="font-serif text-2xl text-navy-900 dark:text-white">Landmark Terdekat</h2>
                        </div>
                        @if(!empty($hotel['landmarks']))
                            <ul class="divide-y divide-gray-100 dark:divide-gray-800">
                                @foreach($hotel['landmarks'] as $lm)
                                    <li rel="roomify:nearLandmark" class="py-3 flex items-center justify-between gap-3">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div class="w-9 h-9 rounded-full bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-400 flex items-center justify-center shrink-0">
                                                <i class="fa-solid fa-map-pin text-sm" aria-hidden="true"></i>
                                            </div>
                                            <div class="min-w-0">
                                                <p property="rdfs:label" class="text-sm font-semibold text-navy-900 dark:text-white truncate">{{ $lm }}</p>
                                                <p class="text-xs text-gray-500 dark:text-gray-400">Medan, Sumatera Utara</p>
                                            </div>
                                        </div>
                                        <a href="{{ route('search', ['landmark' => $lm]) }}"
                                           class="px-3 py-1 rounded-full bg-emerald-50 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-xs font-semibold shrink-0 hover:bg-emerald-700 hover:text-white transition-colors">
                                            Hotel Sekitar
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <div class="text-center py-6 text-gray-500 dark:text-gray-400">
                                <p class="text-sm">Dekat pusat kota Medan</p>
                            </div>
                        @endif
                    </section>

                    <!-- External SPARQL Landmarks (Server-rendered summary) -->
                    <section aria-labelledby="ext-sparql-heading"
                             class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800 p-6">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                            <div class="flex items-center gap-2.5">
                                <span class="h-px w-5 bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>
                                <h2 id="ext-sparql-heading" class="font-serif text-2xl text-navy-900 dark:text-white">
                                    Landmark Sekitar — {{ strtolower($hotel['external_source'] ?? 'dbpedia') }}
                                </h2>
                            </div>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                <i class="fa-solid fa-network-wired text-xs" aria-hidden="true"></i>
                                SPARQL Federated: {{ ($hotel['external_source'] ?? '') === 'wikidata' ? 'query.wikidata.org' : 'dbpedia.org/sparql' }}
                            </span>
                        </div>
                        <p class="text-xs text-gray-600 dark:text-gray-400 mb-4">
                            Titik menarik di sekitar hotel dari endpoint federasi (<strong class="text-navy-900 dark:text-white">{{ strtoupper($hotel['external_source'] ?? 'DBpedia') }}</strong>).
                        </p>
                        @if(!empty($hotel['external_landmarks']))
                            <ul class="divide-y divide-gray-100 dark:divide-gray-800">
                                @foreach($hotel['external_landmarks'] as $elm)
                                    <li class="py-3 flex items-center justify-between gap-3">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div class="w-8 h-8 rounded-full bg-gray-100 dark:bg-gray-800 flex items-center justify-center text-emerald-700 dark:text-emerald-400 shrink-0">
                                                <i class="fa-solid fa-landmark-dome text-xs" aria-hidden="true"></i>
                                            </div>
                                            <div class="min-w-0">
                                                <p class="text-sm font-semibold text-navy-900 dark:text-white truncate">{{ $elm['nama'] ?? 'Landmark' }}</p>
                                                <p class="text-[11px] text-gray-500 dark:text-gray-400 font-mono tabular-nums">
                                                    {{ number_format((float)($elm['lat'] ?? 0), 4) }}, {{ number_format((float)($elm['lon'] ?? 0), 4) }}
                                                </p>
                                            </div>
                                        </div>
                                        @if(!empty($elm['jarak']))
                                            <span class="text-xs font-semibold text-emerald-800 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 px-3 py-0.5 rounded-full shrink-0">
                                                {{ $elm['jarak'] }}
                                            </span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="text-xs text-gray-500 dark:text-gray-400 py-4 text-center">Data titik penting sekitar terhubung dengan basis pengetahuan DBpedia.</p>
                        @endif
                    </section>

                    <!-- Guest Reviews (A7 Verified Stay & Review Gating) -->
                    <section id="reviews-section" aria-labelledby="reviews-heading"
                             class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800 p-6 space-y-6">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <span class="h-px w-5 bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>
                                <h2 id="reviews-heading" class="font-serif text-2xl text-navy-900 dark:text-white">Ulasan Tamu</h2>
                            </div>
                            @if($ratingVal > 0 || $dbReviewCount > 0)
                                <div class="flex items-center gap-2.5">
                                    <span class="font-serif text-4xl text-emerald-700 dark:text-emerald-400 tabular-nums">
                                        {{ number_format($ratingVal, 1) }}
                                    </span>
                                    <div>
                                        <div class="flex gap-0.5 mb-0.5">
                                            @for($i=1;$i<=5;$i++)
                                                <i class="fa-solid fa-star {{ $i <= round($ratingVal) ? 'text-amber-500' : 'text-gray-300 dark:text-gray-700' }} text-xs" aria-hidden="true"></i>
                                            @endfor
                                        </div>
                                        @if($displayReviewCount > 0)
                                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                                {{ $dbReviewCount > 0 ? $dbReviewCount . ' ulasan Verified stay' : $displayReviewCount . ' ulasan' }}
                                            </p>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>

                        @if(session('review_status'))
                            <div role="status" class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm flex items-start gap-2.5">
                                <i class="fa-solid fa-circle-check mt-0.5 shrink-0" aria-hidden="true"></i>
                                <span>{{ session('review_status') }}</span>
                            </div>
                        @endif

                        @if($errors->has('booking_id') || $errors->has('rating') || $errors->has('comment'))
                            <div role="alert" class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-sm flex items-start gap-2.5">
                                <i class="fa-solid fa-circle-exclamation mt-0.5 shrink-0" aria-hidden="true"></i>
                                <span>{{ $errors->first('booking_id') ?: ($errors->first('rating') ?: $errors->first('comment')) }}</span>
                            </div>
                        @endif

                        <div class="space-y-2.5">
                            @foreach(['Kebersihan' => 92, 'Lokasi' => 88, 'Layanan' => 90, 'Fasilitas' => 85, 'Nilai' => 87] as $aspect => $pct)
                                <div class="flex items-center gap-3 text-xs">
                                    <label for="rev-bar-{{ strtolower($aspect) }}" class="w-20 text-gray-600 dark:text-gray-400 font-medium shrink-0">{{ $aspect }}</label>
                                    <progress id="rev-bar-{{ strtolower($aspect) }}" value="{{ $pct }}" max="100" class="flex-1 h-2 accent-emerald-600 dark:accent-emerald-500"></progress>
                                    <span class="font-semibold text-navy-900 dark:text-white w-7 text-right tabular-nums">{{ number_format($pct/20, 1) }}</span>
                                </div>
                            @endforeach
                        </div>

                        @if(Auth::check() && isset($eligibleBookings) && $eligibleBookings->isNotEmpty())
                            <form action="{{ route('reviews.store', ['id' => $id]) }}"
                                  method="POST"
                                  class="p-5 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/80 space-y-4">
                                @csrf
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <h3 class="font-bold text-sm text-navy-900 dark:text-white">Tulis Ulasan Verified Stay</h3>
                                        <p class="text-xs text-gray-600 dark:text-gray-300">Khusus tamu dengan pemesanan lunas yang sudah check-out.</p>
                                    </div>
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-700 text-white">
                                        <i class="fa-solid fa-shield-check" aria-hidden="true"></i>
                                        <span>Verified stay</span>
                                    </span>
                                </div>

                                <div>
                                    <label for="review_booking_id" class="block text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1.5">
                                        Pilih Pemesanan Terverifikasi
                                    </label>
                                    <select id="review_booking_id"
                                            name="booking_id"
                                            required
                                            class="w-full min-h-[44px] px-3.5 py-2 rounded-xl bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-700 text-xs sm:text-sm text-navy-900 dark:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                                        @foreach($eligibleBookings as $eb)
                                            <option value="{{ $eb->id }}" {{ old('booking_id') == $eb->id ? 'selected' : '' }}>
                                                {{ $eb->booking_code }} &mdash; {{ $eb->room_type }} (Check-out {{ optional($eb->checkout_date)->format('d M Y') }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <fieldset>
                                    <legend class="text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-2">Rating Menginap</legend>
                                    <div class="flex flex-wrap gap-2">
                                        @for($r = 5; $r >= 1; $r--)
                                            <label class="cursor-pointer">
                                                <input type="radio" name="rating" value="{{ $r }}" class="sr-only peer" {{ (int) old('rating', 5) === $r ? 'checked' : '' }} required>
                                                <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-xs font-semibold text-navy-900 dark:text-gray-200 peer-checked:bg-emerald-700 peer-checked:text-white peer-checked:border-emerald-700 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-600 transition-colors motion-reduce:transition-none">
                                                    <i class="fa-solid fa-star text-amber-400 text-[10px]" aria-hidden="true"></i>
                                                    <span>{{ $r }}</span>
                                                </span>
                                            </label>
                                        @endfor
                                    </div>
                                </fieldset>

                                <div>
                                    <label for="review_comment" class="block text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1.5">
                                        Ulasan Anda <span class="text-rose-600" aria-hidden="true">*</span>
                                    </label>
                                    <textarea id="review_comment"
                                              name="comment"
                                              rows="3"
                                              required
                                              minlength="10"
                                              maxlength="1000"
                                              placeholder="Ceritakan kenyamanan kamar, pelayanan, dan lokasi hotel..."
                                              class="w-full px-3.5 py-2.5 rounded-xl bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-700 text-sm text-navy-900 dark:text-white placeholder-gray-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">{{ old('comment') }}</textarea>
                                </div>

                                <div class="flex justify-end">
                                    <button type="submit"
                                            class="px-5 py-2.5 rounded-full bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold shadow-sm transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                                        Kirim Ulasan Verified Stay
                                    </button>
                                </div>
                            </form>
                        @else
                            <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-800/70 border border-gray-200 dark:border-gray-700 text-xs text-gray-600 dark:text-gray-300 flex items-center justify-between gap-3 flex-wrap">
                                <span class="flex items-center gap-2">
                                    <i class="fa-solid fa-lock text-emerald-600 dark:text-emerald-400" aria-hidden="true"></i>
                                    <span>Ulasan <strong>Verified stay</strong> hanya dapat dikirim oleh akun yang sudah menyelesaikan masa menginap (<code class="font-mono">paid</code> &amp; check-out lewat).</span>
                                </span>
                                @guest
                                    <a href="{{ route('login') }}" class="text-emerald-700 dark:text-emerald-400 font-semibold hover:underline shrink-0">
                                        Masuk untuk klaim/ulas &rarr;
                                    </a>
                                @endguest
                            </div>
                        @endif

                        <div class="grid sm:grid-cols-2 gap-4">
                            @forelse($verifiedReviews ?? [] as $rev)
                                <article class="bg-gray-50 dark:bg-gray-800/70 border border-emerald-200/80 dark:border-emerald-900 rounded-2xl p-5 space-y-3">
                                    <div class="flex items-start gap-3">
                                        <div class="w-9 h-9 rounded-full bg-emerald-700 flex items-center justify-center text-white font-bold text-sm shrink-0">
                                            {{ strtoupper(substr($rev->reviewer_name ?? 'T', 0, 1)) }}
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <p class="text-sm font-semibold text-navy-900 dark:text-white truncate">{{ $rev->reviewer_name ?? 'Tamu Roomify' }}</p>
                                                @if($rev->verified_stay)
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 dark:bg-emerald-950/70 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                                        <i class="fa-solid fa-circle-check text-[9px]" aria-hidden="true"></i>
                                                        <span>Verified stay</span>
                                                    </span>
                                                @endif
                                            </div>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ optional($rev->created_at)->format('d M Y') }}</p>
                                        </div>
                                        <div class="flex gap-0.5 shrink-0" aria-label="Rating {{ $rev->rating }} dari 5">
                                            @for($i=1;$i<=5;$i++)
                                                <i class="fa-solid fa-star text-[10px] {{ $i <= (int) $rev->rating ? 'text-amber-500' : 'text-gray-300 dark:text-gray-700' }}" aria-hidden="true"></i>
                                            @endfor
                                        </div>
                                    </div>
                                    <p class="text-xs sm:text-sm text-gray-700 dark:text-gray-300 leading-relaxed">{{ $rev->comment }}</p>
                                </article>
                            @empty
                                @foreach([
                                    ['name'=>'Andi S.', 'rating'=>5, 'date'=>'Oktober 2024', 'text'=>'Hotel yang luar biasa! Fasilitas lengkap, pelayanan ramah, dan lokasi sangat strategis di pusat kota Medan.'],
                                    ['name'=>'Budi W.', 'rating'=>4, 'date'=>'September 2024', 'text'=>'Kamar bersih dan nyaman. Sarapan sangat enak. Akan kembali lagi untuk kunjungan berikutnya.'],
                                ] as $rev)
                                    <article class="bg-gray-50 dark:bg-gray-800/70 border border-gray-100 dark:border-gray-800 rounded-2xl p-5">
                                        <div class="flex items-center gap-3 mb-3">
                                            <div class="w-9 h-9 rounded-full bg-navy-900 dark:bg-emerald-700 flex items-center justify-center text-white font-bold text-sm shrink-0">
                                                {{ substr($rev['name'], 0, 1) }}
                                            </div>
                                            <div>
                                                <p class="text-sm font-semibold text-navy-900 dark:text-white">{{ $rev['name'] }}</p>
                                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $rev['date'] }}</p>
                                            </div>
                                            <div class="ml-auto flex gap-0.5">
                                                @for($i=1;$i<=5;$i++)
                                                    <i class="fa-solid fa-star text-[10px] {{ $i <= $rev['rating'] ? 'text-amber-500' : 'text-gray-300 dark:text-gray-700' }}" aria-hidden="true"></i>
                                                @endfor
                                            </div>
                                        </div>
                                        <p class="text-xs sm:text-sm text-gray-700 dark:text-gray-300 leading-relaxed">{{ $rev['text'] }}</p>
                                    </article>
                                @endforeach
                            @endforelse
                        </div>
                    </section>
                </div>

                <!-- RIGHT COLUMN: STICKY RESERVATION SUMMARY -->
                <div>
                    <div id="booking-card" class="lg:sticky lg:top-28 lg:self-start">
                        <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-lg border border-gray-100 dark:border-gray-800 overflow-hidden">
                            <div class="bg-navy-900 px-6 py-5 text-white">
                                <div class="flex items-center justify-between mb-1.5">
                                    <span class="text-[11px] font-semibold uppercase tracking-widest text-emerald-300">
                                        Penawaran Terbaik
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-600 text-white text-[10px] font-semibold uppercase tracking-wide">
                                        {{ $hasRooms ? 'Kamar Tersedia' : 'Direktori' }}
                                    </span>
                                </div>
                                <div class="flex items-baseline gap-2 mt-1">
                                    <span class="font-serif text-3xl sm:text-4xl text-white">
                                        {{ $hasPrice ? 'Rp ' . number_format((int) $hotel['startPrice'], 0, ',', '.') : 'Lihat Tarif' }}
                                    </span>
                                    @if($hasPrice)
                                        <span class="text-gray-300 text-xs">/malam</span>
                                    @endif
                                </div>
                                @if($ratingVal > 0)
                                    <div class="flex items-center gap-1.5 mt-2 text-xs text-gray-300">
                                        <i class="fa-solid fa-star text-amber-400" aria-hidden="true"></i>
                                        <span class="text-white font-semibold">{{ number_format($ratingVal, 1) }}</span>
                                        @if($displayReviewCount > 0)
                                            <span>&middot; {{ $displayReviewCount }} ulasan</span>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            <div class="p-6 space-y-5">
                                <div class="grid grid-cols-2 gap-3">
                                    <div class="p-3.5 rounded-2xl bg-gray-50 dark:bg-gray-800/80 border border-gray-100 dark:border-gray-800">
                                        <span class="text-[10px] text-gray-500 dark:text-gray-400 font-semibold uppercase block tracking-wider">Check-in</span>
                                        <span class="text-sm font-bold text-navy-900 dark:text-white flex items-center gap-1.5 mt-0.5">
                                            <i class="fa-solid fa-clock text-emerald-600 dark:text-emerald-400 text-xs" aria-hidden="true"></i> 14.00 WIB
                                        </span>
                                    </div>
                                    <div class="p-3.5 rounded-2xl bg-gray-50 dark:bg-gray-800/80 border border-gray-100 dark:border-gray-800">
                                        <span class="text-[10px] text-gray-500 dark:text-gray-400 font-semibold uppercase block tracking-wider">Check-out</span>
                                        <span class="text-sm font-bold text-navy-900 dark:text-white flex items-center gap-1.5 mt-0.5">
                                            <i class="fa-solid fa-clock-rotate-left text-emerald-600 dark:text-emerald-400 text-xs" aria-hidden="true"></i> 12.00 WIB
                                        </span>
                                    </div>
                                </div>

                                <ul class="space-y-2.5 text-xs text-gray-700 dark:text-gray-300">
                                    <li class="flex items-center gap-2.5">
                                        <span class="w-5 h-5 rounded-full bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-400 flex items-center justify-center text-[10px] shrink-0" aria-hidden="true">
                                            <i class="fa-solid fa-id-card"></i>
                                        </span>
                                        <span>Wajib NIK e-KTP 16 digit saat check-in</span>
                                    </li>
                                    <li class="flex items-center gap-2.5">
                                        <span class="w-5 h-5 rounded-full bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-400 flex items-center justify-center text-[10px] shrink-0" aria-hidden="true">
                                            <i class="fa-solid fa-bolt"></i>
                                        </span>
                                        <span>Konfirmasi instan &amp; kode booking resmi</span>
                                    </li>
                                    <li class="flex items-center gap-2.5">
                                        <span class="w-5 h-5 rounded-full bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-400 flex items-center justify-center text-[10px] shrink-0" aria-hidden="true">
                                            <i class="fa-solid fa-shield-halved"></i>
                                        </span>
                                        <span>Harga transparan tanpa biaya tersembunyi</span>
                                    </li>
                                </ul>

                                @if($hasRooms)
                                    <a href="{{ route('booking.form', ['id' => $id]) }}"
                                       class="w-full py-3.5 px-6 rounded-full bg-emerald-700 hover:bg-emerald-800 text-white font-semibold text-sm flex items-center justify-center gap-2 shadow-sm hover:shadow-md transition-all focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                                        <span>Lanjut ke Formulir Pemesanan</span>
                                        <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                                    </a>
                                @else
                                    <div class="p-3.5 rounded-2xl bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 text-xs text-amber-800 dark:text-amber-300 font-semibold text-center">
                                        Data kamar belum tersedia untuk reservasi online
                                    </div>
                                    <button type="button" disabled
                                            class="w-full py-3.5 rounded-full bg-gray-200 dark:bg-gray-800 text-gray-500 dark:text-gray-400 font-semibold text-sm flex items-center justify-center gap-2 cursor-not-allowed">
                                        <i class="fa-solid fa-lock text-xs" aria-hidden="true"></i>
                                        <span>Pemesanan Belum Tersedia</span>
                                    </button>
                                @endif

                                <div class="pt-4 border-t border-gray-100 dark:border-gray-800 space-y-3">
                                    <button type="button" onclick="toggleChatbot()"
                                            class="w-full py-2.5 px-4 rounded-full bg-gray-50 hover:bg-emerald-50 dark:bg-gray-800 dark:hover:bg-gray-700 text-navy-900 dark:text-gray-200 text-xs font-semibold border border-gray-200 dark:border-gray-700 transition-colors flex items-center justify-center gap-2">
                                        <i class="fa-solid fa-sparkles text-emerald-600 dark:text-emerald-400" aria-hidden="true"></i>
                                        <span>Tanya AI Concierge tentang Hotel Ini</span>
                                    </button>
                                    <div class="flex items-center justify-center gap-4 text-[11px] text-gray-500 dark:text-gray-400">
                                        <span class="flex items-center gap-1"><i class="fa-solid fa-qrcode text-emerald-600 dark:text-emerald-400" aria-hidden="true"></i> QRIS</span>
                                        <span class="flex items-center gap-1"><i class="fa-solid fa-building-columns text-emerald-600 dark:text-emerald-400" aria-hidden="true"></i> VA</span>
                                        <span class="flex items-center gap-1"><i class="fa-solid fa-lock text-emerald-600 dark:text-emerald-400" aria-hidden="true"></i> 100% Aman</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- External SPARQL Landmarks Section (Async Live Fetch) -->
            <section id="section-landmark-eksternal" aria-labelledby="async-sparql-heading"
                     class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-100 dark:border-gray-800 p-6 shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 mb-4 border-b border-gray-100 dark:border-gray-800">
                    <div>
                        <h2 id="async-sparql-heading" class="font-serif text-xl sm:text-2xl text-navy-900 dark:text-white flex items-center gap-2">
                            <i class="fa-solid fa-network-wired text-emerald-600 dark:text-emerald-400 text-base" aria-hidden="true"></i>
                            <span>Landmark Sekitar (SPARQL Eksternal Live)</span>
                        </h2>
                        <p class="text-xs text-gray-600 dark:text-gray-400 mt-1">
                            Dikueri secara asinkron dari basis pengetahuan web semantik.
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-gray-600 dark:text-gray-400">Sumber:</span>
                        <span id="ext-source-badge" class="px-3 py-1 rounded-full text-xs font-semibold bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-gray-700">
                            Memuat...
                        </span>
                    </div>
                </div>

                <div class="text-[11px] font-mono text-gray-500 dark:text-gray-400 mb-4 truncate">
                    Endpoint: <span id="ext-endpoint-text" class="text-navy-900 dark:text-gray-200">Menghubungkan...</span>
                </div>

                <div id="ext-loading" class="text-xs text-gray-500 dark:text-gray-400 py-4 text-center">
                    <i class="fa-solid fa-spinner motion-safe:animate-spin mr-1.5 text-emerald-600" aria-hidden="true"></i>
                    Mengambil data landmark dari SPARQL endpoint...
                </div>

                <div id="ext-landmarks-list" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3"></div>
            </section>
        </div>
    </div>

    <!-- Native Top-Layer Photo Lightbox (<dialog>) -->
    <dialog id="lightbox"
            closedby="any"
            aria-label="Penampil foto hotel"
            class="m-auto max-w-[94vw] max-h-[92vh] bg-transparent p-0 border-0 overscroll-contain backdrop:overflow-hidden backdrop:overscroll-contain backdrop:bg-navy-950/90 backdrop:backdrop-blur-sm">
        <div class="relative flex items-center justify-center p-2 sm:p-6">
            <button type="button" autofocus onclick="closeLightbox()" aria-label="Tutup lightbox foto"
                    class="fixed top-4 right-4 text-white bg-white/15 hover:bg-white/25 rounded-full w-11 h-11 flex items-center justify-center transition-colors focus-visible:outline-2 focus-visible:outline-white">
                <i class="fa-solid fa-xmark text-xl" aria-hidden="true"></i>
            </button>
            <button type="button" onclick="prevPhoto()" aria-label="Foto sebelumnya"
                    class="fixed left-4 top-1/2 -translate-y-1/2 text-white bg-white/15 hover:bg-white/25 rounded-full w-11 h-11 flex items-center justify-center transition-colors focus-visible:outline-2 focus-visible:outline-white">
                <i class="fa-solid fa-chevron-left text-lg" aria-hidden="true"></i>
            </button>
            <button type="button" onclick="nextPhoto()" aria-label="Foto berikutnya"
                    class="fixed right-4 top-1/2 -translate-y-1/2 text-white bg-white/15 hover:bg-white/25 rounded-full w-11 h-11 flex items-center justify-center transition-colors focus-visible:outline-2 focus-visible:outline-white">
                <i class="fa-solid fa-chevron-right text-lg" aria-hidden="true"></i>
            </button>
            <img id="lightbox-img" src="{{ asset('images/placeholder.svg') }}" alt="Foto galeri {{ $hotel['nama'] ?? 'hotel' }}"
                 class="max-w-[88vw] max-h-[82vh] rounded-2xl object-contain shadow-2xl">
        </div>
    </dialog>

    <!-- Native Top-Layer RDF Metadata Dialog (<dialog>) -->
    <dialog id="rdf-modal"
            closedby="any"
            aria-labelledby="rdf-modal-title"
            class="m-auto w-[min(95vw,52rem)] max-h-[90vh] p-0 rounded-2xl bg-white dark:bg-gray-900 text-navy-900 dark:text-gray-100 border border-gray-200 dark:border-gray-800 shadow-2xl overscroll-contain backdrop:overflow-hidden backdrop:overscroll-contain backdrop:bg-navy-950/65 backdrop:backdrop-blur-sm">
        <div class="flex flex-col max-h-[90vh] overflow-hidden p-6 sm:p-8 space-y-5">
            <header class="flex justify-between items-center border-b border-gray-100 dark:border-gray-800 pb-4 shrink-0">
                <div>
                    <h1 id="rdf-modal-title" class="font-serif text-2xl text-navy-900 dark:text-white flex items-center gap-2">
                        <i class="fa-solid fa-code text-emerald-600 dark:text-emerald-400 text-lg" aria-hidden="true"></i>
                        <span>Metadata Semantik &amp; RDF Triples</span>
                    </h1>
                    <p class="text-xs text-gray-600 dark:text-gray-400 mt-0.5">Representasi ontologi formal properti {{ $hotel['nama'] ?? 'Hotel' }}</p>
                </div>
                <button type="button" autofocus onclick="closeRdfModal()" aria-label="Tutup modal metadata RDF"
                        class="w-9 h-9 rounded-full border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 flex items-center justify-center">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>

            <!-- Accessible Tablist (Single row scrollable) -->
            <div role="tablist" aria-label="Format serialisasi RDF" class="flex items-center gap-2 border-b border-gray-100 dark:border-gray-800 pb-2 overflow-x-auto text-xs shrink-0">
                <button type="button" role="tab" aria-selected="true" onclick="switchMetaTab('jsonld')" id="tab-meta-jsonld" class="px-4 py-2 rounded-full font-semibold bg-emerald-700 text-white whitespace-nowrap shrink-0">JSON-LD</button>
                <button type="button" role="tab" aria-selected="false" onclick="switchMetaTab('turtle')" id="tab-meta-turtle" class="px-4 py-2 rounded-full font-semibold text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 whitespace-nowrap shrink-0">Turtle (.ttl)</button>
                <button type="button" role="tab" aria-selected="false" onclick="switchMetaTab('rdfa')" id="tab-meta-rdfa" class="px-4 py-2 rounded-full font-semibold text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 whitespace-nowrap shrink-0">RDFa (HTML)</button>
                <button type="button" role="tab" aria-selected="false" onclick="switchMetaTab('sparql')" id="tab-meta-sparql" class="px-4 py-2 rounded-full font-semibold text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 whitespace-nowrap shrink-0">SPARQL Query</button>
            </div>

            <div id="meta-panel-jsonld" role="tabpanel" aria-labelledby="tab-meta-jsonld" tabindex="0" class="meta-panel flex-1 overflow-hidden flex flex-col min-h-0">
                <div class="flex items-center justify-between text-xs text-gray-500 dark:text-gray-400 mb-2">
                    <span>Schema.org + Roomify Ontology Linked Data</span>
                    <div class="flex gap-3">
                        <button type="button" onclick="copySnippet('code-jsonld')" class="hover:text-emerald-600 font-semibold"><i class="fa-regular fa-copy mr-1" aria-hidden="true"></i>Salin</button>
                        <button type="button" onclick="downloadSnippet('code-jsonld', 'hotel-{{ $id }}.json', 'application/ld+json')" class="hover:text-emerald-600 font-semibold"><i class="fa-solid fa-download mr-1" aria-hidden="true"></i>Unduh</button>
                    </div>
                </div>
                <pre id="code-jsonld" class="bg-navy-950 text-emerald-300 p-4 rounded-2xl text-xs overflow-auto font-mono flex-1 leading-relaxed border border-gray-800">{
  "@@context": {
    "roomify": "https://roomify.example/ontology#",
    "schema": "https://schema.org/",
    "rdfs": "http://www.w3.org/2000/01/rdf-schema#"
  },
  "@id": "https://roomify.example/ontology#{{ $id }}",
  "@type": ["schema:Hotel", "roomify:Hotel"],
  "schema:name": "{{ addslashes($hotel['nama'] ?? '') }}",
  "schema:address": "{{ addslashes($hotel['alamat'] ?? '') }}",
  "roomify:dataSource": "{{ $hotel['dataSource'] ?? 'google_maps' }}",
  @if(!empty($hotel['startPrice']))"roomify:startPrice": {{ $hotel['startPrice'] }},@endif
  @if(!empty($hotel['starRating']))"roomify:starRating": {{ $hotel['starRating'] }},@endif
  @if(!empty($hotel['rating']))"roomify:rating": {{ $hotel['rating'] }},@endif
  "schema:geo": {
    "@type": "schema:GeoCoordinates",
    "schema:latitude": {{ $hotel['latitude'] ?? 3.5952 }},
    "schema:longitude": {{ $hotel['longitude'] ?? 98.6722 }}
  }
}</pre>
            </div>

            <div id="meta-panel-turtle" role="tabpanel" aria-labelledby="tab-meta-turtle" hidden class="meta-panel flex-1 overflow-hidden flex flex-col min-h-0">
                <div class="flex items-center justify-between text-xs text-gray-500 dark:text-gray-400 mb-2">
                    <span>W3C Turtle Triples RDF</span>
                    <div class="flex gap-3">
                        <button type="button" onclick="copySnippet('code-turtle')" class="hover:text-emerald-600 font-semibold"><i class="fa-regular fa-copy mr-1" aria-hidden="true"></i>Salin</button>
                        <button type="button" onclick="downloadSnippet('code-turtle', 'hotel-{{ $id }}.ttl', 'text/turtle')" class="hover:text-emerald-600 font-semibold"><i class="fa-solid fa-download mr-1" aria-hidden="true"></i>Unduh</button>
                    </div>
                </div>
                <pre id="code-turtle" class="bg-navy-950 text-sky-300 p-4 rounded-2xl text-xs overflow-auto font-mono flex-1 leading-relaxed border border-gray-800">@prefix roomify: &lt;https://roomify.example/ontology#&gt; .
@prefix schema: &lt;https://schema.org/&gt; .

roomify:{{ $id }} a roomify:Hotel, schema:Hotel ;
    roomify:name "{{ addslashes($hotel['nama'] ?? '') }}" ;
    roomify:address "{{ addslashes($hotel['alamat'] ?? '') }}" ;
    roomify:dataSource "{{ $hotel['dataSource'] ?? 'google_maps' }}" ;
    roomify:latitude {{ $hotel['latitude'] ?? 3.5952 }} ;
    roomify:longitude {{ $hotel['longitude'] ?? 98.6722 }} .</pre>
            </div>

            <div id="meta-panel-rdfa" role="tabpanel" aria-labelledby="tab-meta-rdfa" hidden class="meta-panel flex-1 overflow-hidden flex flex-col min-h-0">
                <div class="flex items-center justify-between text-xs text-gray-500 dark:text-gray-400 mb-2">
                    <span>Snippet HTML5 + RDFa Markup</span>
                    <div class="flex gap-3">
                        <button type="button" onclick="copySnippet('code-rdfa')" class="hover:text-emerald-600 font-semibold"><i class="fa-regular fa-copy mr-1" aria-hidden="true"></i>Salin</button>
                        <button type="button" onclick="downloadSnippet('code-rdfa', 'hotel-{{ $id }}.html', 'text/html')" class="hover:text-emerald-600 font-semibold"><i class="fa-solid fa-download mr-1" aria-hidden="true"></i>Unduh</button>
                    </div>
                </div>
                <pre id="code-rdfa" class="bg-navy-950 text-amber-300 p-4 rounded-2xl text-xs overflow-auto font-mono flex-1 leading-relaxed border border-gray-800">&lt;div typeof="roomify:Hotel schema:Hotel" about="https://roomify.example/ontology#{{ $id }}"&gt;
  &lt;h1 property="schema:name roomify:name"&gt;{{ $hotel['nama'] ?? '' }}&lt;/h1&gt;
  &lt;p property="schema:address roomify:address"&gt;{{ $hotel['alamat'] ?? '' }}&lt;/p&gt;
  &lt;div property="schema:geo" typeof="schema:GeoCoordinates"&gt;
    &lt;meta property="schema:latitude" content="{{ $hotel['latitude'] ?? 3.5952 }}" /&gt;
    &lt;meta property="schema:longitude" content="{{ $hotel['longitude'] ?? 98.6722 }}" /&gt;
  &lt;/div&gt;
&lt;/div&gt;</pre>
            </div>

            <div id="meta-panel-sparql" role="tabpanel" aria-labelledby="tab-meta-sparql" hidden class="meta-panel flex-1 overflow-hidden flex flex-col min-h-0">
                <div class="flex items-center justify-between text-xs text-gray-500 dark:text-gray-400 mb-2">
                    <span>SPARQL Query yang Digunakan</span>
                    <div class="flex gap-3">
                        <button type="button" onclick="copySnippet('code-sparql')" class="hover:text-emerald-600 font-semibold"><i class="fa-regular fa-copy mr-1" aria-hidden="true"></i>Salin</button>
                        <button type="button" onclick="downloadSnippet('code-sparql', 'hotel-{{ $id }}.sparql', 'application/sparql-query')" class="hover:text-emerald-600 font-semibold"><i class="fa-solid fa-download mr-1" aria-hidden="true"></i>Unduh</button>
                    </div>
                </div>
                <pre id="code-sparql" class="bg-navy-950 text-emerald-200 p-4 rounded-2xl text-xs overflow-auto font-mono flex-1 leading-relaxed border border-gray-800">PREFIX roomify: &lt;https://roomify.example/ontology#&gt;

SELECT ?nama ?alamat ?deskripsi ?bintang ?rating ?jumlahReview ?harga ?lat ?lon ?foto ?dataSource WHERE {
  roomify:{{ $id }} a roomify:Hotel ;
    roomify:name ?nama ;
    roomify:address ?alamat .
  OPTIONAL { roomify:{{ $id }} roomify:startPrice ?harga }
  OPTIONAL { roomify:{{ $id }} roomify:starRating ?bintang }
  OPTIONAL { roomify:{{ $id }} roomify:rating ?rating }
} LIMIT 1</pre>
            </div>

            <footer class="flex items-center justify-between pt-3 border-t border-gray-100 dark:border-gray-800 shrink-0">
                <a href="{{ url('/semantik') }}" class="text-xs font-semibold text-emerald-700 dark:text-emerald-400 hover:underline">
                    Buka SPARQL Playground Lengkap &rarr;
                </a>
                <button type="button" onclick="closeRdfModal()" class="bg-navy-900 dark:bg-emerald-700 hover:bg-navy-800 text-white font-semibold text-xs px-5 py-2.5 rounded-full">
                    Tutup
                </button>
            </footer>
        </div>
    </dialog>

    <!-- Share Toast -->
    <div id="share-toast" role="status" aria-live="polite"
         class="fixed bottom-6 left-1/2 -translate-x-1/2 bg-navy-900 text-white px-5 py-2.5 rounded-full text-xs font-semibold shadow-xl opacity-0 pointer-events-none transition-opacity motion-reduce:transition-none z-50">
        Link hotel disalin ke clipboard!
    </div>

    <!-- Scroll to Top -->
    <button type="button" id="scroll-top" aria-label="Kembali ke atas halaman"
            onclick="window.scrollTo({top:0,behavior:window.matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'})"
            class="fixed bottom-24 right-6 bg-navy-900 dark:bg-gray-800 hover:bg-emerald-700 text-white rounded-full w-10 h-10 flex items-center justify-center shadow-lg border border-white/15 opacity-0 pointer-events-none transition-opacity motion-reduce:transition-none z-30 focus-visible:outline-2 focus-visible:outline-emerald-500">
        <i class="fa-solid fa-arrow-up text-xs" aria-hidden="true"></i>
    </button>

    <x-compare-bar />

    @push('scripts')
        <script>
            const HOTEL_LAT = parseFloat("{{ $hotel['latitude'] ?? '3.5952' }}") || 3.5952;
            const HOTEL_LNG = parseFloat("{{ $hotel['longitude'] ?? '98.6722' }}") || 98.6722;
            const HOTEL_NAME = "{{ addslashes($hotel['nama'] ?? 'Hotel') }}";
            const HOTEL_ADDR = "{{ addslashes($hotel['alamat'] ?? 'Medan, Sumatera Utara') }}";

            let map, marker, panorama;
            let directionsService, directionsRenderer;
            let currentUserCoords = null;
            let currentOriginTitle = 'Stasiun Medan (KM 0)';

            const MAP_STYLES = [
                { featureType:'water', elementType:'geometry', stylers:[{color:'#dbeafe'}] },
                { featureType:'landscape', stylers:[{color:'#f9fafb'}] },
                { featureType:'road', elementType:'geometry', stylers:[{color:'#ffffff'}] },
                { featureType:'road', elementType:'geometry.stroke', stylers:[{color:'#e5e7eb'}] },
                { featureType:'poi.park', elementType:'geometry', stylers:[{color:'#dcfce7'}] },
                { featureType:'transit', stylers:[{visibility:'off'}] },
                { featureType:'administrative', elementType:'labels.text.fill', stylers:[{color:'#047857'}] }
            ];

            function initMap() {
                const mapEl = document.getElementById('hotel-map');
                if (!mapEl) return;

                map = new google.maps.Map(mapEl, {
                    center: { lat: HOTEL_LAT, lng: HOTEL_LNG },
                    zoom: 15,
                    styles: MAP_STYLES,
                    mapTypeControl: false,
                    streetViewControl: false,
                    fullscreenControl: true,
                    zoomControl: true
                });

                directionsService = new google.maps.DirectionsService();
                directionsRenderer = new google.maps.DirectionsRenderer({
                    map: map,
                    suppressMarkers: false,
                    polylineOptions: { strokeColor: '#059669', strokeWeight: 6, strokeOpacity: 0.85 }
                });

                const svgMarker = {
                    path: 'M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5S10.62 6.5 12 6.5s2.5 1.12 2.5 2.5S13.38 11.5 12 11.5z',
                    fillColor: '#047857',
                    fillOpacity: 1,
                    strokeColor: '#ffffff',
                    strokeWeight: 2,
                    scale: 2.2,
                    anchor: new google.maps.Point(12, 22),
                };

                marker = new google.maps.Marker({
                    position: { lat: HOTEL_LAT, lng: HOTEL_LNG },
                    map: map,
                    title: HOTEL_NAME,
                    icon: svgMarker
                });

                const infoContent = `
                    <div style="font-family:'Plus Jakarta Sans',sans-serif;padding:6px;min-width:210px;">
                        <div style="font-weight:700;font-size:14px;color:#0f172a;margin-bottom:4px;">${HOTEL_NAME}</div>
                        <div style="font-size:12px;color:#475569;margin-bottom:8px;">${HOTEL_ADDR}</div>
                        <button type="button" onclick="scrollToBooking()"
                             style="width:100%;background:#047857;color:white;text-align:center;padding:6px 12px;border-radius:9999px;border:none;font-size:12px;font-weight:600;cursor:pointer;">
                            Pesan Sekarang
                        </button>
                    </div>`;

                const infoWindow = new google.maps.InfoWindow({ content: infoContent, maxWidth: 260 });
                infoWindow.open(map, marker);
                marker.addListener('click', () => infoWindow.open(map, marker));

                const svEl = document.getElementById('hotel-sv');
                if (svEl) {
                    panorama = new google.maps.StreetViewPanorama(svEl, {
                        position: { lat: HOTEL_LAT, lng: HOTEL_LNG },
                        pov: { heading: 34, pitch: 10 },
                        zoom: 1,
                        addressControl: false,
                        linksControl: true,
                        panControl: true,
                    });
                }

                calculateRouteFromCoords(3.5928, 98.6748, 'Stasiun Kereta Api Medan (KM 0)');
            }

            function calculateRouteFromCurrentLocation() {
                const btn = document.getElementById('btn-my-loc');
                if (btn) btn.innerHTML = '<i class="fa-solid fa-spinner motion-safe:animate-spin"></i> Mendeteksi GPS...';

                if (!navigator.geolocation) {
                    fallbackToCenterPoint('Browser tidak mendukung GPS. Mengarahkan rute dari Stasiun Medan KM 0.');
                    return;
                }

                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        if (btn) btn.innerHTML = '<i class="fa-solid fa-check"></i> Posisi Terdeteksi';
                        currentUserCoords = { lat: position.coords.latitude, lng: position.coords.longitude };
                        currentOriginTitle = 'Lokasi Anda Saat Ini';
                        drawRoute(currentUserCoords, currentOriginTitle);
                    },
                    function() {
                        fallbackToCenterPoint('GPS belum aktif. Menampilkan rute dari Stasiun Medan (KM 0).');
                    },
                    { enableHighAccuracy: true, timeout: 8000, maximumAge: 60000 }
                );
            }

            function fallbackToCenterPoint(msg) {
                const btn = document.getElementById('btn-my-loc');
                if (btn) btn.innerHTML = '<i class="fa-solid fa-location-crosshairs"></i> Dari Posisi Saya';
                currentUserCoords = { lat: 3.5928, lng: 98.6748 };
                currentOriginTitle = 'Stasiun Medan (KM 0)';
                drawRoute(currentUserCoords, currentOriginTitle);
                const originText = document.getElementById('route-origin-text');
                if (originText) originText.innerText = msg;
            }

            function calculateRouteFromCoords(lat, lng, name) {
                currentUserCoords = { lat: lat, lng: lng };
                currentOriginTitle = name;
                drawRoute(currentUserCoords, name);
            }

            function onTravelModeChanged() {
                if (currentUserCoords) drawRoute(currentUserCoords, currentOriginTitle);
            }

            let hotelRouteStepsVisible = false;
            function toggleHotelRouteSteps() {
                const drawer = document.getElementById('hotel-steps-drawer');
                const label = document.getElementById('hotel-steps-btn-label');
                if (!drawer) return;
                hotelRouteStepsVisible = !hotelRouteStepsVisible;
                drawer.classList.toggle('hidden', !hotelRouteStepsVisible);
                if (label) label.innerText = hotelRouteStepsVisible ? 'Tutup Belokan' : 'Petunjuk Belokan';
            }

            function drawRoute(originCoords, originName) {
                if (!map || !directionsService) return;
                switchToMap();

                const modeSelect = document.getElementById('travel-mode-select');
                const modeVal = modeSelect ? modeSelect.value : 'DRIVING';
                const mode = modeVal === 'WALKING' ? google.maps.TravelMode.WALKING : google.maps.TravelMode.DRIVING;

                directionsService.route({
                    origin: originCoords,
                    destination: { lat: HOTEL_LAT, lng: HOTEL_LNG },
                    travelMode: mode
                }, function(result, status) {
                    if (status === google.maps.DirectionsStatus.OK) {
                        if (window.hotelPolyline) { window.hotelPolyline.setMap(null); window.hotelPolyline = null; }
                        if (window.hotelOriginMarker) { window.hotelOriginMarker.setMap(null); window.hotelOriginMarker = null; }
                        directionsRenderer.setDirections(result);
                        const leg = result.routes[0].legs[0];

                        document.getElementById('route-result-banner')?.classList.remove('hidden');
                        const summaryEl = document.getElementById('route-summary-text');
                        if (summaryEl) summaryEl.innerHTML = `Rute ${modeVal === 'WALKING' ? 'Jalan Kaki' : 'Berkendara'}: <strong>${leg.distance.text}</strong> (Estimasi <strong>${leg.duration.text}</strong>)`;
                        const originEl = document.getElementById('route-origin-text');
                        if (originEl) originEl.innerText = `Dari: ${originName} → ${HOTEL_NAME}`;

                        const gmapsBtn = document.getElementById('btn-open-gmaps-nav');
                        if (gmapsBtn) gmapsBtn.href = `https://www.google.com/maps/dir/?api=1&origin=${originCoords.lat},${originCoords.lng}&destination=${HOTEL_LAT},${HOTEL_LNG}&travelmode=${modeVal.toLowerCase()}`;

                        const stepsList = document.getElementById('hotel-steps-list');
                        const stepsCount = document.getElementById('hotel-steps-count');
                        if (stepsList && leg.steps) {
                            if (stepsCount) stepsCount.innerText = `${leg.steps.length} Belokan`;
                            stepsList.innerHTML = leg.steps.map((st, i) => `
                                <div class="p-2 rounded-lg bg-white/5 border border-white/10 flex items-start gap-2.5">
                                    <span class="w-5 h-5 rounded-full bg-emerald-500/20 text-emerald-300 font-bold text-[10px] flex items-center justify-center shrink-0">${i + 1}</span>
                                    <div class="flex-1">
                                        <div class="text-white font-medium">${st.instructions}</div>
                                        <div class="text-[10px] text-gray-400 mt-0.5">${st.distance.text} · ${st.duration.text}</div>
                                    </div>
                                </div>
                            `).join('');
                        }
                    } else {
                        drawRouteWithOSRM(originCoords, originName, modeVal);
                    }
                });
            }

            async function drawRouteWithOSRM(originCoords, originName, modeVal) {
                try {
                    const profile = modeVal === 'WALKING' ? 'foot' : 'driving';
                    const url = `https://router.project-osrm.org/route/v1/${profile}/${originCoords.lng},${originCoords.lat};${HOTEL_LNG},${HOTEL_LAT}?overview=full&geometries=geojson&steps=true`;
                    const res = await fetch(url);
                    if (!res.ok) throw new Error('OSRM failed');
                    const data = await res.json();
                    if (data.code === 'Ok' && data.routes && data.routes.length > 0) {
                        const route = data.routes[0];
                        const coords = route.geometry.coordinates.map(c => ({ lat: c[1], lng: c[0] }));
                        const km = (route.distance / 1000).toFixed(1) + ' km';
                        const mins = Math.max(1, Math.round(route.duration / 60)) + ' mnt';

                        if (directionsRenderer) {
                            try { directionsRenderer.set('directions', null); } catch(e) {}
                        }
                        if (window.hotelPolyline) window.hotelPolyline.setMap(null);
                        if (!window.hotelOriginMarker) {
                            window.hotelOriginMarker = new google.maps.Marker({
                                position: originCoords, map: map, title: originName,
                                icon: { path: google.maps.SymbolPath.CIRCLE, scale: 7, fillColor: '#10b981', fillOpacity: 1, strokeColor: '#ffffff', strokeWeight: 2.5 }
                            });
                        } else {
                            window.hotelOriginMarker.setPosition(originCoords);
                            window.hotelOriginMarker.setMap(map);
                        }
                        window.hotelPolyline = new google.maps.Polyline({ path: coords, strokeColor: '#059669', strokeWeight: 6, strokeOpacity: 0.85, map: map });
                        const bounds = new google.maps.LatLngBounds();
                        coords.forEach(pt => bounds.extend(pt));
                        map.fitBounds(bounds, { top: 40, right: 40, bottom: 40, left: 40 });

                        document.getElementById('route-result-banner')?.classList.remove('hidden');
                        const summaryEl = document.getElementById('route-summary-text');
                        if (summaryEl) summaryEl.innerHTML = `Rute ${modeVal === 'WALKING' ? 'Jalan Kaki' : 'Berkendara'} (OSRM): <strong>${km}</strong> (<strong>${mins}</strong>)`;
                        const originEl = document.getElementById('route-origin-text');
                        if (originEl) originEl.innerText = `Dari: ${originName} → ${HOTEL_NAME}`;
                        return;
                    }
                } catch (e) {}

                if (directionsRenderer) {
                    try { directionsRenderer.set('directions', null); } catch(e) {}
                }
                if (window.hotelPolyline) window.hotelPolyline.setMap(null);
                window.hotelPolyline = new google.maps.Polyline({
                    path: [originCoords, { lat: HOTEL_LAT, lng: HOTEL_LNG }],
                    strokeColor: '#059669', strokeWeight: 5, strokeOpacity: 0.85, map: map
                });
                const bounds = new google.maps.LatLngBounds();
                bounds.extend(originCoords);
                bounds.extend({ lat: HOTEL_LAT, lng: HOTEL_LNG });
                map.fitBounds(bounds, { top: 40, right: 40, bottom: 40, left: 40 });
            }

            function switchToMap() {
                document.getElementById('hotel-map')?.classList.remove('hidden');
                document.getElementById('hotel-sv')?.classList.add('hidden');
                const btnMap = document.getElementById('sv-btn-map');
                const btnSv = document.getElementById('sv-btn-street');
                if (btnMap) btnMap.className = 'px-3.5 py-1.5 rounded-full text-xs font-semibold bg-emerald-700 text-white border border-emerald-700 transition-colors';
                if (btnSv) btnSv.className = 'px-3.5 py-1.5 rounded-full text-xs font-semibold bg-gray-100 dark:bg-gray-800 text-navy-900 dark:text-gray-200 border border-gray-200 dark:border-gray-700 hover:border-emerald-500 transition-colors';
            }

            function switchToStreetView() {
                document.getElementById('hotel-map')?.classList.add('hidden');
                document.getElementById('hotel-sv')?.classList.remove('hidden');
                const btnMap = document.getElementById('sv-btn-map');
                const btnSv = document.getElementById('sv-btn-street');
                if (btnSv) btnSv.className = 'px-3.5 py-1.5 rounded-full text-xs font-semibold bg-emerald-700 text-white border border-emerald-700 transition-colors';
                if (btnMap) btnMap.className = 'px-3.5 py-1.5 rounded-full text-xs font-semibold bg-gray-100 dark:bg-gray-800 text-navy-900 dark:text-gray-200 border border-gray-200 dark:border-gray-700 hover:border-emerald-500 transition-colors';
                if (panorama) setTimeout(() => google.maps.event.trigger(panorama, 'resize'), 100);
            }

            const galleryImages = @json(array_map(fn($g) => asset($g), $hotel['galeri'] ?? []));
            let currentPhotoIdx = 0;

            function switchPhoto(src, idx) {
                const heroImg = document.getElementById('foto-utama');
                if (heroImg) heroImg.src = src;
                currentPhotoIdx = idx;
                document.querySelectorAll('[id^="thumb-wrap-"]').forEach((el, i) => {
                    el.classList.toggle('border-emerald-600', i === idx);
                    el.classList.toggle('ring-2', i === idx);
                    el.classList.toggle('border-transparent', i !== idx);
                });
            }

            function openLightbox(idx) {
                const dlg = document.getElementById('lightbox');
                const img = document.getElementById('lightbox-img');
                currentPhotoIdx = idx || 0;
                if (img) img.src = galleryImages[currentPhotoIdx] || document.getElementById('foto-utama')?.src || '';
                if (dlg && !dlg.open) dlg.showModal();
            }

            function closeLightbox() {
                const dlg = document.getElementById('lightbox');
                if (dlg && dlg.open) dlg.close();
            }

            function prevPhoto() {
                if (!galleryImages.length) return;
                currentPhotoIdx = (currentPhotoIdx - 1 + galleryImages.length) % galleryImages.length;
                document.getElementById('lightbox-img').src = galleryImages[currentPhotoIdx];
            }

            function nextPhoto() {
                if (!galleryImages.length) return;
                currentPhotoIdx = (currentPhotoIdx + 1) % galleryImages.length;
                document.getElementById('lightbox-img').src = galleryImages[currentPhotoIdx];
            }

            function openRdfModal() {
                const dlg = document.getElementById('rdf-modal');
                if (dlg && !dlg.open) dlg.showModal();
            }

            function closeRdfModal() {
                const dlg = document.getElementById('rdf-modal');
                if (dlg && dlg.open) dlg.close();
            }

            function switchMetaTab(tabName) {
                ['jsonld', 'turtle', 'rdfa', 'sparql'].forEach(key => {
                    const tab = document.getElementById('tab-meta-' + key);
                    const panel = document.getElementById('meta-panel-' + key);
                    const active = key === tabName;
                    if (tab) {
                        tab.setAttribute('aria-selected', active ? 'true' : 'false');
                        tab.className = active
                            ? 'px-4 py-2 rounded-full font-semibold bg-emerald-700 text-white whitespace-nowrap shrink-0'
                            : 'px-4 py-2 rounded-full font-semibold text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 whitespace-nowrap shrink-0';
                    }
                    if (panel) {
                        panel.hidden = !active;
                        if (active) panel.setAttribute('tabindex', '0');
                        else panel.removeAttribute('tabindex');
                    }
                });
            }

            function copySnippet(elId) {
                const text = document.getElementById(elId)?.textContent || '';
                navigator.clipboard?.writeText(text).then(() => showToast('Kode disalin ke clipboard!'));
            }

            function downloadSnippet(elId, filename, mime) {
                const text = document.getElementById(elId)?.textContent || '';
                const blob = new Blob([text], { type: mime });
                const a = document.createElement('a');
                a.href = URL.createObjectURL(blob);
                a.download = filename;
                a.click();
            }

            function toggleDesc() {
                const el = document.getElementById('desc-text');
                const btn = document.getElementById('desc-toggle-txt');
                const icon = document.getElementById('desc-toggle-icon');
                if (!el) return;
                const expanded = !el.classList.contains('line-clamp-4');
                el.classList.toggle('line-clamp-4', expanded);
                if (btn) btn.textContent = expanded ? 'Baca selengkapnya' : 'Sembunyikan';
                if (icon) icon.classList.toggle('rotate-180', !expanded);
            }

            function scrollToBooking() {
                const behavior = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
                document.getElementById('booking-card')?.scrollIntoView({ behavior, block: 'start' });
            }

            function showToast(msg) {
                const toast = document.getElementById('share-toast');
                if (!toast) return;
                toast.textContent = msg;
                toast.classList.remove('opacity-0');
                setTimeout(() => toast.classList.add('opacity-0'), 2400);
            }

            function shareHotel() {
                const url = window.location.href;
                if (navigator.share) {
                    navigator.share({ title: HOTEL_NAME, url });
                } else {
                    navigator.clipboard?.writeText(url).then(() => showToast('Link hotel disalin ke clipboard!'));
                }
            }

            document.addEventListener('keydown', e => {
                const dlg = document.getElementById('lightbox');
                if (!dlg || !dlg.open) return;
                if (e.key === 'ArrowLeft') prevPhoto();
                if (e.key === 'ArrowRight') nextPhoto();
            });

            window.addEventListener('scroll', () => {
                const btn = document.getElementById('scroll-top');
                if (!btn) return;
                const show = window.scrollY > 400;
                btn.classList.toggle('opacity-0', !show);
                btn.classList.toggle('pointer-events-none', !show);
            });

            document.addEventListener('DOMContentLoaded', () => {
                ['lightbox', 'rdf-modal'].forEach(dlgId => {
                    const dlg = document.getElementById(dlgId);
                    if (dlg && !('closedBy' in HTMLDialogElement.prototype)) {
                        const outside = (e) => {
                            const r = dlg.getBoundingClientRect();
                            return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
                        };
                        let downOut = false;
                        dlg.addEventListener('pointerdown', e => { downOut = outside(e); });
                        dlg.addEventListener('pointerup', e => { if (downOut && outside(e)) dlg.close(); });
                    }
                });

                const hotelId = "{{ $id }}";
                if (hotelId) {
                    fetch(`/api/landmark-eksternal/${encodeURIComponent(hotelId)}`)
                        .then(res => res.json())
                        .then(data => {
                            const badge = document.getElementById('ext-source-badge');
                            const endpointText = document.getElementById('ext-endpoint-text');
                            const listContainer = document.getElementById('ext-landmarks-list');
                            const loadingEl = document.getElementById('ext-loading');

                            if (loadingEl) loadingEl.style.display = 'none';
                            if (badge && data.sumber) {
                                badge.textContent = data.sumber;
                                badge.className = data.sumber === 'local-fuseki'
                                    ? 'px-3 py-1 rounded-full text-xs font-semibold bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800'
                                    : 'px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800';
                            }
                            if (endpointText && data.endpoint) endpointText.textContent = data.endpoint;

                            if (listContainer && data.items && data.items.length > 0) {
                                listContainer.innerHTML = data.items.map(item => `
                                    <div class="p-3.5 rounded-2xl border border-gray-100 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/70 flex items-center justify-between gap-3">
                                        <div class="min-w-0">
                                            <h3 class="font-semibold text-sm text-navy-900 dark:text-white truncate">${item.nama}</h3>
                                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 font-mono tabular-nums">
                                                ${parseFloat(item.lat || 0).toFixed(4)}, ${parseFloat(item.lon || 0).toFixed(4)}
                                            </p>
                                        </div>
                                        <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-emerald-50 dark:bg-emerald-950/70 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 shrink-0">
                                            ${item.jarak}
                                        </span>
                                    </div>
                                `).join('');
                            } else if (listContainer) {
                                listContainer.innerHTML = '<p class="text-xs text-gray-500 dark:text-gray-400 py-3 text-center col-span-full">Tidak ada landmark eksternal dalam radius pencarian.</p>';
                            }
                        })
                        .catch(() => {
                            const loadingEl = document.getElementById('ext-loading');
                            if (loadingEl) loadingEl.textContent = 'Gagal memuat landmark eksternal.';
                        });
                }
            });
        </script>
        <script async defer
                src="https://maps.googleapis.com/maps/api/js?key={{ config('services.google_maps.key') }}&callback=initMap&libraries=places,geometry">
        </script>
    @endpush
</x-app-layout>
