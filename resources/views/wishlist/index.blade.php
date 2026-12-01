<x-app-layout nav-active="wishlist">
    <x-slot name="title">Wishlist Hotel Favorit Anda — Roomify Medan</x-slot>
    <x-slot name="description">Daftar hotel pilihan di Medan yang Anda simpan secara lokal tanpa perlu login. Bandingkan harga, rating, jarak landmark, dan lanjutkan pemesanan kapan saja.</x-slot>

    <div x-data="{
            loading: true,
            items: [],
            compareIds: [],
            filterQ: '',
            sortBy: 'recent',
            announcement: '',
            init() {
                this.loadWishlist();
                this.loadCompare();
                this.loading = false;
                window.addEventListener('roomify:wishlist-updated', () => this.loadWishlist());
                window.addEventListener('roomify:compare-updated', () => this.loadCompare());
                window.addEventListener('storage', (e) => {
                    if (!e.key || e.key === 'roomify_wishlist') this.loadWishlist();
                    if (!e.key || e.key === 'roomify_compare') this.loadCompare();
                });
            },
            loadWishlist() {
                try {
                    const raw = JSON.parse(localStorage.getItem('roomify_wishlist') || '[]');
                    this.items = Array.isArray(raw) ? raw : [];
                } catch (e) {
                    this.items = [];
                }
            },
            loadCompare() {
                try {
                    const raw = JSON.parse(localStorage.getItem('roomify_compare') || '[]');
                    this.compareIds = Array.isArray(raw) ? raw.map(x => String(x.id)) : [];
                } catch (e) {
                    this.compareIds = [];
                }
            },
            removeWish(id, nama) {
                try {
                    this.items = this.items.filter(x => String(x.id) !== String(id));
                    localStorage.setItem('roomify_wishlist', JSON.stringify(this.items));
                    window.dispatchEvent(new CustomEvent('roomify:wishlist-updated', { detail: { count: this.items.length } }));
                    this.announce(nama + ' dihapus dari wishlist. ' + this.items.length + ' hotel tersisa.');
                } catch (e) {}
            },
            clearAllWishlist() {
                try {
                    this.items = [];
                    localStorage.setItem('roomify_wishlist', '[]');
                    window.dispatchEvent(new CustomEvent('roomify:wishlist-updated', { detail: { count: 0 } }));
                    this.announce('Semua hotel di wishlist telah dihapus.');
                } catch (e) {}
            },
            isCompared(id) {
                return this.compareIds.includes(String(id));
            },
            toggleCompare(item) {
                try {
                    let list = JSON.parse(localStorage.getItem('roomify_compare') || '[]');
                    if (!Array.isArray(list)) list = [];
                    const idx = list.findIndex(x => String(x.id) === String(item.id));
                    if (idx >= 0) {
                        list.splice(idx, 1);
                        this.announce(item.nama + ' dikeluarkan dari perbandingan.');
                    } else if (list.length < 3) {
                        list.push(item);
                        this.announce(item.nama + ' ditambahkan ke perbandingan (' + list.length + ' dari 3).');
                    }
                    this.compareIds = list.map(x => String(x.id));
                    localStorage.setItem('roomify_compare', JSON.stringify(list));
                    window.dispatchEvent(new CustomEvent('roomify:compare-updated', { detail: { items: list } }));
                } catch (e) {}
            },
            announce(msg) {
                this.announcement = '';
                this.$nextTick(() => {
                    this.announcement = msg;
                });
            },
            filteredItems() {
                const q = this.filterQ.trim().toLowerCase();
                let list = this.items.filter(item => {
                    if (!q) return true;
                    const hay = [
                        item.nama || '',
                        item.alamat || '',
                        item.primaryBadge || '',
                        ...(Array.isArray(item.fasilitas) ? item.fasilitas : [])
                    ].join(' ').toLowerCase();
                    return hay.includes(q);
                });

                if (this.sortBy === 'price_asc') {
                    list = [...list].sort((a, b) => (Number(a.harga) || 999999999) - (Number(b.harga) || 999999999));
                } else if (this.sortBy === 'price_desc') {
                    list = [...list].sort((a, b) => (Number(b.harga) || 0) - (Number(a.harga) || 0));
                } else if (this.sortBy === 'rating') {
                    list = [...list].sort((a, b) => (parseFloat(b.rating) || 0) - (parseFloat(a.rating) || 0));
                } else if (this.sortBy === 'match') {
                    list = [...list].sort((a, b) => (Number(b.matchScore) || 0) - (Number(a.matchScore) || 0));
                }
                return list;
            },
            formatRp(val) {
                const n = Number(val || 0);
                return n > 0 ? ('Rp ' + n.toLocaleString('id-ID')) : '';
            }
        }"
        class="bg-gray-50 dark:bg-gray-950 min-h-screen">

        <!-- Centralized Screen-Reader Polite Live Region -->
        <div role="status" aria-live="polite" aria-atomic="true" class="sr-only" x-text="announcement"></div>

        <!-- Editorial Hero Header -->
        <section aria-labelledby="wishlist-heading" class="relative overflow-hidden bg-navy-900 text-white border-b border-gray-800">
            <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-br from-navy-950 via-navy-900 to-emerald-950/85"></div>
            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
                <!-- Breadcrumb -->
                <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-gray-300 mb-6">
                    <a href="{{ route('home') }}" class="hover:text-emerald-300 transition-colors focus-visible:outline-2 focus-visible:outline-emerald-400 rounded">Beranda</a>
                    <i class="fa-solid fa-chevron-right text-[9px] text-gray-500" aria-hidden="true"></i>
                    <span class="font-semibold text-white">Wishlist Hotel</span>
                </nav>

                <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                    <div class="max-w-2xl space-y-3">
                        <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-rose-500/15 border border-rose-400/30 text-rose-200 text-xs font-semibold tracking-wider uppercase">
                            <i class="fa-solid fa-heart text-[11px]" aria-hidden="true"></i>
                            <span>Kurasi Pribadi &bull; Tanpa Login</span>
                        </span>

                        <h1 id="wishlist-heading" class="font-serif text-3xl sm:text-5xl font-normal tracking-tight leading-tight text-white">
                            Hotel <span class="italic text-emerald-400">Favorit</span> Anda
                        </h1>

                        <p class="text-sm sm:text-base text-gray-300 leading-relaxed">
                            Simpan hotel pilihan di Medan ke browser ini, bandingkan tarif dan skor semantiknya, lalu lanjutkan reservasi kapan saja.
                        </p>
                    </div>

                    <!-- Summary & Clear Actions -->
                    <div class="flex flex-wrap items-center gap-3 shrink-0">
                        <div class="px-4 py-2.5 rounded-2xl bg-white/10 backdrop-blur-md border border-white/15">
                            <span class="block text-[11px] uppercase tracking-wider text-gray-300 font-semibold">Total Tersimpan</span>
                            <span class="font-serif text-2xl text-emerald-300 tabular-nums">
                                <span x-text="items.length">0</span> Hotel
                            </span>
                        </div>

                        <button type="button"
                                x-show="items.length > 0"
                                x-cloak
                                @click="clearAllWishlist()"
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-white/10 hover:bg-rose-600/80 text-white border border-white/20 text-xs font-semibold transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-white">
                            <i class="fa-solid fa-trash-can text-[11px]" aria-hidden="true"></i>
                            <span>Kosongkan Wishlist</span>
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <!-- Main Body -->
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">

            <!-- Filter & Sort Bar (Shown when wishlist is non-empty) -->
            <div x-show="items.length > 0"
                 x-cloak
                 class="bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-2xl p-4 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="relative flex-1 max-w-md">
                    <label for="wishlist-filter-q" class="sr-only">Filter hotel tersimpan berdasarkan nama, alamat, atau fasilitas</label>
                    <input type="search"
                           id="wishlist-filter-q"
                           x-model="filterQ"
                           placeholder="Filter nama hotel, jalan, landmark, atau fasilitas..."
                           class="w-full bg-gray-50 dark:bg-gray-800/80 border border-gray-200 dark:border-gray-700 rounded-full px-4 py-2 pl-10 text-xs text-navy-900 dark:text-gray-100 placeholder-gray-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                    <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-emerald-600 dark:text-emerald-400 text-xs" aria-hidden="true"></i>
                </div>

                <div class="flex items-center gap-3 flex-wrap">
                    <span class="text-xs text-gray-600 dark:text-gray-400 tabular-nums">
                        Menampilkan <strong class="text-navy-900 dark:text-white" x-text="filteredItems().length"></strong> dari <span x-text="items.length"></span>
                    </span>

                    <div class="flex items-center gap-2">
                        <label for="wishlist-sort" class="text-xs font-semibold text-gray-600 dark:text-gray-400">Urutkan:</label>
                        <select id="wishlist-sort"
                                x-model="sortBy"
                                class="bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-navy-900 dark:text-gray-100 text-xs font-semibold rounded-full px-3.5 py-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                            <option value="recent">Terbaru Disimpan</option>
                            <option value="price_asc">Harga Terendah</option>
                            <option value="price_desc">Harga Tertinggi</option>
                            <option value="rating">Rating Tertinggi</option>
                            <option value="match">Kecocokan Semantik</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Consistent Skeleton Loading Grid (Wishlist Hydration) -->
            <div id="wishlist-skeleton-grid"
                 x-show="loading"
                 role="status"
                 aria-live="polite"
                 aria-label="Memuat daftar hotel wishlist"
                 class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @for($i = 0; $i < 3; $i++)
                    <x-skeleton-card />
                @endfor
            </div>

            <!-- Saved Hotels Grid -->
            <div x-show="filteredItems().length > 0"
                 x-cloak
                 class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                <template x-for="item in filteredItems()" :key="item.id">
                    <article class="relative bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-2xl overflow-hidden shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 motion-reduce:transition-none motion-reduce:transform-none flex flex-col group focus-within:ring-2 focus-within:ring-emerald-600 focus-within:ring-offset-2 dark:focus-within:ring-offset-gray-950">

                        <!-- Photo Wrapper -->
                        <div class="relative overflow-hidden aspect-[4/3] bg-gray-100 dark:bg-gray-800">
                            <img :src="item.foto || '{{ asset('images/placeholder.svg') }}'"
                                 :alt="(item.nama || 'Hotel') + ' — ' + (item.alamat || 'Kota Medan')"
                                 loading="lazy"
                                 decoding="async"
                                 width="800"
                                 height="600"
                                 x-on:error="$el.src='{{ asset('images/placeholder.svg') }}'"
                                 class="w-full h-full aspect-[4/3] object-cover transition-transform duration-500 group-hover:scale-105 motion-reduce:transition-none motion-reduce:transform-none">

                            <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-t from-navy-950/70 via-transparent to-black/20 pointer-events-none"></div>

                            <!-- Top Left Badges -->
                            <div class="absolute top-3 left-3 flex items-center gap-1.5 pointer-events-none">
                                <span x-show="Number(item.bintang) > 0"
                                      class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold text-amber-300 bg-navy-900/85 backdrop-blur-sm shadow-sm">
                                    <i class="fa-solid fa-star text-[10px]" aria-hidden="true"></i>
                                    <span x-text="item.bintang"></span>
                                </span>
                                <span x-show="item.rating"
                                      class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold text-white bg-emerald-700/95 backdrop-blur-sm shadow-sm">
                                    <span class="text-amber-200" aria-hidden="true">&#9733;</span>
                                    <span x-text="item.rating"></span>
                                </span>
                            </div>

                            <!-- Top Right: Remove from Wishlist Button -->
                            <button type="button"
                                    @click.stop.prevent="removeWish(item.id, item.nama || 'Hotel')"
                                    :aria-label="'Hapus ' + (item.nama || 'hotel') + ' dari wishlist'"
                                    class="absolute top-3 right-3 z-10 w-9 h-9 rounded-full bg-rose-600 hover:bg-rose-700 text-white border border-rose-400/50 shadow-sm flex items-center justify-center transition-colors motion-reduce:transition-none cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                                <i class="fa-solid fa-heart text-sm" aria-hidden="true"></i>
                            </button>
                        </div>

                        <!-- Card Body -->
                        <div class="p-5 flex-1 flex flex-col">
                            <!-- Top Meta Row + Compare Checkbox -->
                            <div class="mb-2 flex items-center justify-between gap-2">
                                <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 inline-flex items-center gap-1 min-w-0 truncate">
                                    <i class="fa-solid fa-circle-check text-[9px] shrink-0" aria-hidden="true"></i>
                                    <span class="truncate" x-text="item.dataSource || 'Hotel Tersimpan'"></span>
                                </span>

                                <label @click.stop
                                       :title="!isCompared(item.id) && compareIds.length >= 3 ? 'Maksimal 3 hotel untuk dibandingkan' : 'Pilih untuk dibandingkan'"
                                       :class="isCompared(item.id) ? 'border-emerald-600 bg-emerald-50 dark:bg-emerald-950/70 text-emerald-800 dark:text-emerald-300' : 'border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800/80 text-gray-700 dark:text-gray-300 hover:border-emerald-500'"
                                       class="relative z-10 shrink-0 inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border text-[11px] font-semibold cursor-pointer transition-colors motion-reduce:transition-none focus-within:ring-2 focus-within:ring-emerald-600">
                                    <input type="checkbox"
                                           :checked="isCompared(item.id)"
                                           :disabled="!isCompared(item.id) && compareIds.length >= 3"
                                           @change="toggleCompare(item)"
                                           :aria-label="'Bandingkan ' + (item.nama || 'hotel')"
                                           class="w-3.5 h-3.5 rounded border-gray-300 dark:border-gray-600 accent-emerald-600 dark:accent-emerald-500 disabled:opacity-40 cursor-pointer">
                                    <span>Bandingkan</span>
                                </label>
                            </div>

                            <!-- Title (Stretched Link) -->
                            <h2 class="font-bold text-navy-900 dark:text-white text-base leading-snug mb-1.5 line-clamp-1 group-hover:text-emerald-700 dark:group-hover:text-emerald-400 transition-colors">
                                <a :href="item.url || ('/hotel/' + item.id)"
                                   x-text="item.nama || 'Hotel Medan'"
                                   class="after:absolute after:inset-0 focus:outline-none"></a>
                            </h2>

                            <!-- Address -->
                            <p class="text-xs text-gray-600 dark:text-gray-400 flex items-start gap-1.5 mb-3">
                                <i class="fa-solid fa-location-dot text-emerald-600 dark:text-emerald-400 mt-0.5 shrink-0" aria-hidden="true"></i>
                                <span class="line-clamp-1" x-text="item.alamat || 'Medan, Sumatera Utara'"></span>
                            </p>

                            <!-- Landmark Distance Pills -->
                            <div x-show="item.primaryBadge || item.walkBadge" class="flex flex-wrap items-center gap-1.5 mb-3">
                                <span x-show="item.primaryBadge"
                                      class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-800/70">
                                    <span aria-hidden="true">📍</span>
                                    <span x-text="item.primaryBadge"></span>
                                </span>
                                <span x-show="item.walkBadge"
                                      class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-blue-50 dark:bg-blue-950/60 text-blue-800 dark:text-blue-300 border border-blue-200/80 dark:border-blue-800/70">
                                    <span aria-hidden="true">🚶</span>
                                    <span x-text="item.walkBadge"></span>
                                </span>
                            </div>

                            <!-- Facility Chips -->
                            <div x-show="Array.isArray(item.fasilitas) && item.fasilitas.length > 0" class="flex flex-wrap gap-1.5 mb-3">
                                <template x-for="fac in (item.fasilitas || []).slice(0, 3)" :key="fac">
                                    <span class="inline-flex items-center gap-1 bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-[11px] font-medium px-2.5 py-0.5 rounded-full">
                                        <i class="fa-solid fa-check text-emerald-600 dark:text-emerald-400 text-[9px]" aria-hidden="true"></i>
                                        <span x-text="fac"></span>
                                    </span>
                                </template>
                            </div>

                            <!-- Semantic Match Score (if stored) -->
                            <div x-show="Number(item.matchScore) > 0"
                                 class="mb-3 p-2.5 rounded-2xl bg-gray-50 dark:bg-gray-800/70 border border-gray-100 dark:border-gray-800">
                                <div class="flex items-center justify-between gap-2 text-xs mb-1.5">
                                    <span class="font-medium text-gray-700 dark:text-gray-200">
                                        <strong class="font-bold text-emerald-700 dark:text-emerald-400" x-text="(item.matchScore || 0) + '%'"></strong> cocok
                                    </span>
                                    <span class="text-[10px] font-medium text-gray-500 dark:text-gray-400">Semantik</span>
                                </div>
                                <progress :value="Number(item.matchScore || 0)"
                                          max="100"
                                          :aria-label="'Kecocokan semantik ' + (item.nama || 'hotel') + ' ' + (item.matchScore || 0) + ' persen'"
                                          class="w-full h-2 block accent-emerald-600 dark:accent-emerald-500"></progress>
                            </div>

                            <div class="flex-1"></div>

                            <!-- Footer Price + CTA -->
                            <footer class="pt-3.5 mt-2 border-t border-gray-100 dark:border-gray-800 flex items-end justify-between gap-2">
                                <div>
                                    <span class="text-[11px] text-gray-500 dark:text-gray-400 block" x-text="Number(item.harga) > 0 ? 'Mulai dari' : 'Tarif Kamar'"></span>
                                    <template x-if="Number(item.harga) > 0">
                                        <div class="flex items-baseline gap-1">
                                            <span class="text-lg font-bold text-navy-900 dark:text-white" x-text="formatRp(item.harga)"></span>
                                            <span class="text-[11px] text-gray-500 dark:text-gray-400">/malam</span>
                                        </div>
                                    </template>
                                    <template x-if="!Number(item.harga)">
                                        <span class="inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1 rounded-full bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 mt-0.5">
                                            Lihat tarif
                                        </span>
                                    </template>
                                </div>

                                <span aria-hidden="true"
                                      class="px-4 py-2 rounded-full bg-emerald-700 group-hover:bg-emerald-800 text-white font-semibold text-xs shadow-sm inline-flex items-center gap-1.5 transition-colors shrink-0">
                                    <span>Detail</span>
                                    <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                                </span>
                            </footer>
                        </div>
                    </article>
                </template>
            </div>

            <!-- Filter No-Match State (Wishlist has items, filter query didn't match) -->
            <div x-show="items.length > 0 && filteredItems().length === 0"
                 x-cloak
                 class="bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-2xl p-10 text-center shadow-sm">
                <i class="fa-solid fa-filter-circle-xmark text-3xl text-emerald-600 dark:text-emerald-400 mb-3" aria-hidden="true"></i>
                <h2 class="font-serif text-2xl text-navy-900 dark:text-white mb-1">Tidak Ada yang Cocok</h2>
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-5">
                    Tidak ada hotel di wishlist yang cocok dengan kata kunci "<span class="font-semibold" x-text="filterQ"></span>".
                </p>
                <button type="button"
                        @click="filterQ = ''"
                        class="px-5 py-2.5 rounded-full bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold transition-colors">
                    Tampilkan Semua Wishlist
                </button>
            </div>

            <!-- Editorial Empty State (When Wishlist is Empty) -->
            <section x-show="!loading && items.length === 0"
                     x-cloak
                     aria-labelledby="wishlist-empty-title"
                     class="bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-3xl p-8 sm:p-14 text-center shadow-sm">
                <div class="relative w-24 h-24 mx-auto mb-6 flex items-center justify-center">
                    <span aria-hidden="true" class="absolute inset-0 rounded-full bg-rose-100 dark:bg-rose-950/60"></span>
                    <span aria-hidden="true" class="absolute inset-2.5 rounded-full bg-rose-50 dark:bg-rose-900/40 border border-rose-200 dark:border-rose-800"></span>
                    <i class="fa-solid fa-heart text-3xl text-rose-600 dark:text-rose-400 relative z-10" aria-hidden="true"></i>
                </div>

                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-[11px] font-semibold uppercase tracking-widest mb-3">
                    Wishlist Masih Kosong
                </span>

                <h2 id="wishlist-empty-title" class="font-serif text-3xl sm:text-4xl font-normal text-navy-900 dark:text-white mb-3">
                    Simpan Penginapan <span class="italic text-emerald-700 dark:text-emerald-400">Impian</span> Anda
                </h2>

                <p class="text-sm text-gray-600 dark:text-gray-400 max-w-md mx-auto leading-relaxed mb-8">
                    Ketuk tombol hati <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 text-[10px] mx-0.5" aria-hidden="true"><i class="fa-solid fa-heart"></i></span> pada kartu atau halaman detail hotel untuk menyimpannya di sini—tanpa perlu daftar akun.
                </p>

                <div class="flex flex-col sm:flex-row items-center justify-center gap-3 mb-8">
                    <a href="{{ route('search') }}"
                       class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-full bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-semibold shadow-sm transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                        <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i>
                        <span>Jelajahi 312 Hotel Medan</span>
                    </a>
                    <a href="{{ route('landmark.index') }}"
                       class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 hover:border-emerald-500 text-navy-900 dark:text-gray-100 text-sm font-semibold transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-emerald-600">
                        <i class="fa-solid fa-landmark text-emerald-600 dark:text-emerald-400 text-xs" aria-hidden="true"></i>
                        <span>Telusuri 24 Landmark</span>
                    </a>
                </div>

                <!-- Quick Landmark Inspiration Chips -->
                <div class="pt-6 border-t border-gray-100 dark:border-gray-800">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-3">
                        Mulai dari area populer di Medan:
                    </p>
                    <div class="flex flex-wrap items-center justify-center gap-2">
                        @foreach(['Istana Maimun', 'Sun Plaza', 'Universitas Sumatera Utara', 'Merdeka Walk', 'Tjong A Fie Mansion'] as $spot)
                            <a href="{{ route('search', ['landmark' => $spot]) }}"
                               class="px-3.5 py-1.5 rounded-full text-xs font-semibold bg-gray-100 dark:bg-gray-800 hover:bg-emerald-50 dark:hover:bg-emerald-950/60 text-navy-900 dark:text-gray-200 hover:text-emerald-800 dark:hover:text-emerald-300 border border-gray-200 dark:border-gray-700 hover:border-emerald-400 transition-colors">
                                📍 {{ $spot }}
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>
        </div>
    </div>

    <x-compare-bar />
</x-app-layout>
