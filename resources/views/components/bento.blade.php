@props(['hotels' => []])

@if(count($hotels) > 0)
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5 lg:gap-6">
    @foreach($hotels as $hotel)
        @php
            $isLarge = $loop->first;
            $hotelUrl = route('hotel.detail', ['id' => $hotel['id']]);
            $hotelPhoto = asset($hotel['foto'] ?? 'images/placeholder.svg');
            $facilities = $hotel['facilities'] ?? [];
        @endphp

        <article class="relative bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-2xl overflow-hidden shadow-sm hover:shadow-xl transition-all duration-300 hover:-translate-y-1 motion-reduce:transition-none motion-reduce:transform-none flex flex-col justify-between group focus-within:ring-2 focus-within:ring-emerald-600 focus-within:ring-offset-2 dark:focus-within:ring-offset-gray-950 {{ $isLarge ? 'md:col-span-2 lg:col-span-2 lg:row-span-2' : '' }}">

            <div>
                <!-- Media (strictly aspect-[4/3] object-cover) -->
                <div class="relative overflow-hidden bg-gray-100 dark:bg-gray-800">
                    <img src="{{ $hotelPhoto }}"
                         alt="{{ $hotel['nama'] }} — {{ $hotel['alamat'] ?? 'Kota Medan' }}"
                         loading="lazy"
                         decoding="async"
                         width="800"
                         height="600"
                         class="w-full aspect-[4/3] object-cover transition-transform duration-500 group-hover:scale-105 motion-reduce:transition-none motion-reduce:transform-none"
                         onerror="this.src='{{ asset('images/placeholder.svg') }}'">

                    <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-t from-navy-950/75 via-navy-950/15 to-transparent"></div>

                    <!-- Top Badges -->
                    <div class="absolute top-3.5 left-3.5 right-3.5 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            @if($isLarge)
                                <span class="inline-flex items-center gap-1.5 bg-emerald-600 text-white text-[11px] font-semibold uppercase tracking-wider px-3 py-1 rounded-full shadow-sm">
                                    <i class="fa-solid fa-award text-[10px]" aria-hidden="true"></i>
                                    <span>Pilihan Editor</span>
                                </span>
                            @endif
                            <span class="inline-flex items-center gap-1 bg-navy-900/85 backdrop-blur-sm text-amber-300 text-[11px] font-semibold px-2.5 py-1 rounded-full">
                                <i class="fa-solid fa-star text-[10px]" aria-hidden="true"></i>
                                <span>{{ $hotel['star'] ?? 4 }} Bintang</span>
                            </span>
                        </div>

                        @if(!empty($hotel['rating']))
                            <span class="inline-flex items-center gap-1 bg-white/95 text-navy-900 text-[11px] font-semibold px-2.5 py-1 rounded-full shadow-sm shrink-0">
                                <span class="text-amber-500" aria-hidden="true">★</span>
                                <span>{{ $hotel['rating'] }}</span>
                                @if(!empty($hotel['reviews']))
                                    <span class="text-gray-500">({{ number_format((int) $hotel['reviews']) }})</span>
                                @endif
                            </span>
                        @endif
                    </div>

                    <!-- Bottom Landmark Overlay -->
                    @if(!empty($hotel['landmark']))
                        <div class="absolute bottom-3 left-3.5 right-3.5 flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-1.5 text-white text-xs font-medium bg-navy-950/60 backdrop-blur-md border border-white/15 px-3 py-1 rounded-full">
                                <i class="fa-solid fa-location-crosshairs text-emerald-300 text-[11px]" aria-hidden="true"></i>
                                <span>{{ $hotel['landmark'] }}</span>
                            </span>
                        </div>
                    @endif
                </div>

                <!-- Card Content -->
                <div class="{{ $isLarge ? 'p-6 sm:p-7 pb-4' : 'p-4 sm:p-5 pb-3' }}">
                    @if($isLarge && !empty($hotel['editorial']))
                        <p class="text-xs font-semibold uppercase tracking-widest text-emerald-700 dark:text-emerald-400 mb-2">
                            {{ $hotel['editorial'] }}
                        </p>
                    @endif

                    <h3 class="{{ $isLarge ? 'font-serif text-2xl sm:text-3xl leading-tight' : 'font-bold text-base leading-snug line-clamp-1' }} text-navy-900 dark:text-white group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors">
                        <a href="{{ $hotelUrl }}"
                           class="after:absolute after:inset-0 focus:outline-none">
                            {{ $hotel['nama'] }}
                        </a>
                    </h3>

                    <p class="{{ $isLarge ? 'text-sm mt-2' : 'text-xs mt-1 line-clamp-1' }} text-gray-600 dark:text-gray-400 flex items-center gap-1.5">
                        <i class="fa-solid fa-location-dot text-emerald-600 dark:text-emerald-400 shrink-0" aria-hidden="true"></i>
                        <span class="truncate">{{ $hotel['alamat'] ?? 'Kota Medan' }}</span>
                    </p>

                    @if($isLarge && !empty($hotel['summary']))
                        <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed mt-3 [text-wrap:pretty]">
                            {{ $hotel['summary'] }}
                        </p>
                    @endif

                    @if(count($facilities) > 0)
                        <div class="flex flex-wrap gap-1.5 {{ $isLarge ? 'mt-4' : 'mt-3' }}">
                            @foreach(array_slice($facilities, 0, $isLarge ? 5 : 2) as $f)
                                <span class="text-[11px] font-medium bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 px-2.5 py-0.5 rounded-full">
                                    {{ $f }}
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <!-- Card Footer -->
            <footer class="{{ $isLarge ? 'px-6 sm:px-7 pb-6 pt-4' : 'px-4 sm:px-5 pb-4 pt-3' }} border-t border-gray-100 dark:border-gray-800 flex items-center justify-between gap-2">
                <div>
                    <span class="text-[11px] text-gray-500 dark:text-gray-400 block">Mulai dari</span>
                    <div class="flex items-baseline gap-1">
                        <span class="{{ $isLarge ? 'text-xl sm:text-2xl' : 'text-base' }} font-bold text-navy-900 dark:text-white">
                            Rp {{ number_format((int) ($hotel['harga'] ?? 0), 0, ',', '.') }}
                        </span>
                        <span class="text-[11px] text-gray-500 dark:text-gray-400">/malam</span>
                    </div>
                </div>

                <span aria-hidden="true"
                      class="inline-flex items-center gap-1.5 rounded-full font-semibold transition-colors {{ $isLarge ? 'px-5 py-2.5 text-sm bg-emerald-600 group-hover:bg-emerald-700 text-white shadow-sm' : 'px-3.5 py-1.5 text-xs bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 group-hover:bg-emerald-600 group-hover:text-white' }}">
                    <span>{{ $isLarge ? 'Lihat Kamar' : 'Detail' }}</span>
                    <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                </span>
            </footer>

        </article>
    @endforeach
</div>
@endif
