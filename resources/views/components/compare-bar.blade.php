<div x-data="{
        items: [],
        modalOpen: false,
        init() {
            this.load();
            window.addEventListener('roomify:compare-updated', (e) => {
                if (e.detail && Array.isArray(e.detail.items)) {
                    this.items = e.detail.items.slice(0, 3);
                } else {
                    this.load();
                }
                if (this.modalOpen && this.items.length < 2) {
                    this.closeModal();
                }
            });

            const dlg = this.$refs.compareDialog;
            if (dlg && !('closedBy' in HTMLDialogElement.prototype)) {
                const outside = (e) => {
                    const r = dlg.getBoundingClientRect();
                    return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
                };
                let pressedOutside = false;
                dlg.addEventListener('pointerdown', (e) => {
                    pressedOutside = outside(e);
                });
                dlg.addEventListener('pointerup', (e) => {
                    if (pressedOutside && outside(e)) {
                        dlg.close();
                    }
                });
            }
        },
        load() {
            try {
                const raw = JSON.parse(localStorage.getItem('roomify_compare') || '[]');
                this.items = Array.isArray(raw) ? raw.slice(0, 3) : [];
            } catch (e) {
                this.items = [];
            }
        },
        persist() {
            try {
                localStorage.setItem('roomify_compare', JSON.stringify(this.items));
                window.dispatchEvent(new CustomEvent('roomify:compare-updated', { detail: { items: this.items } }));
            } catch (e) {}
        },
        remove(id) {
            this.items = this.items.filter(x => String(x.id) !== String(id));
            this.persist();
            if (this.modalOpen && this.items.length < 2) {
                this.closeModal();
            }
        },
        clearAll() {
            this.items = [];
            this.persist();
            if (this.modalOpen) {
                this.closeModal();
            }
        },
        openModal() {
            if (this.items.length < 2 || !this.$refs.compareDialog) return;
            if (!this.$refs.compareDialog.open) {
                this.$refs.compareDialog.showModal();
                this.modalOpen = true;
            }
        },
        closeModal() {
            if (this.$refs.compareDialog && this.$refs.compareDialog.open) {
                this.$refs.compareDialog.close();
            }
            this.modalOpen = false;
        },
        onDialogClose() {
            if (this.$refs.compareDialog) {
                this.$refs.compareDialog.returnValue = '';
            }
            this.modalOpen = false;
        },
        formatRp(price) {
            const val = Number(price || 0);
            if (!val) return 'Lihat tarif';
            return 'Rp ' + val.toLocaleString('id-ID');
        },
        pricedItems() {
            return this.items.filter(x => Number(x.harga || 0) > 0);
        },
        lowestPrice() {
            const priced = this.pricedItems();
            if (priced.length < 2) return null;
            return Math.min(...priced.map(x => Number(x.harga)));
        },
        highestMatch() {
            const scores = this.items.map(x => Number(x.matchScore || 0)).filter(n => n > 0);
            return scores.length >= 2 ? Math.max(...scores) : null;
        }
    }"
    class="contents">

    <!-- Floating Compare Bar (Bottom, clears AI Concierge bottom-right FAB) -->
    <aside x-show="items.length > 0"
           x-cloak
           x-transition:enter="transition ease-out duration-200 motion-reduce:transition-none"
           x-transition:enter-start="opacity-0 translate-y-4"
           x-transition:enter-end="opacity-100 translate-y-0"
           x-transition:leave="transition ease-in duration-150 motion-reduce:transition-none"
           x-transition:leave-start="opacity-100 translate-y-0"
           x-transition:leave-end="opacity-0 translate-y-4"
           aria-label="Bar perbandingan hotel terpilih"
           class="fixed bottom-4 left-4 right-20 sm:right-auto sm:left-1/2 sm:-translate-x-1/2 z-40 sm:w-[min(44rem,calc(100vw-11rem))] bg-navy-900/95 dark:bg-gray-900/95 backdrop-blur-xl text-white border border-white/15 rounded-2xl shadow-2xl px-4 py-3">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 min-w-0">
                <span class="sr-only" aria-live="polite"
                      x-text="items.length < 2 ? '1 dari 3 hotel dipilih. Pilih minimal 1 hotel lagi untuk membandingkan.' : items.length + ' dari 3 hotel siap dibandingkan.'"></span>

                <template x-for="item in items" :key="item.id">
                    <div class="inline-flex items-center gap-2 pl-1.5 pr-2 py-1 rounded-full bg-white/10 border border-white/15 max-w-full">
                        <img :src="item.foto || '{{ asset('images/placeholder.svg') }}'"
                             :alt="item.nama"
                             width="28"
                             height="28"
                             loading="lazy"
                             class="w-7 h-7 rounded-full object-cover shrink-0 bg-gray-800">
                        <span x-text="item.nama" class="text-xs font-medium text-white truncate max-w-[115px] sm:max-w-[130px]"></span>
                        <button type="button"
                                @click="remove(item.id)"
                                :aria-label="'Hapus ' + item.nama + ' dari perbandingan'"
                                class="w-5 h-5 rounded-full hover:bg-white/20 text-gray-300 hover:text-white flex items-center justify-center transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-emerald-400">
                            <i class="fa-solid fa-xmark text-[10px]" aria-hidden="true"></i>
                        </button>
                    </div>
                </template>

                <span x-show="items.length < 2"
                      class="text-xs text-amber-200 font-medium pl-1">
                    Pilih <span x-text="2 - items.length"></span> hotel lagi (maks. 3)
                </span>
            </div>

            <div class="flex items-center justify-end gap-2 shrink-0">
                <button type="button"
                        @click="clearAll()"
                        class="px-3 py-2 rounded-full text-xs font-semibold text-gray-300 hover:text-white hover:bg-white/10 transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-emerald-400">
                    Hapus
                </button>
                <button type="button"
                        @click="openModal()"
                        :disabled="items.length < 2"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-xs font-semibold bg-emerald-600 hover:bg-emerald-500 text-white shadow-sm disabled:bg-gray-700 disabled:text-gray-300 disabled:cursor-not-allowed transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-400">
                    <i class="fa-solid fa-scale-balanced text-[11px]" aria-hidden="true"></i>
                    <span>Bandingkan (<span x-text="items.length"></span>/3)</span>
                </button>
            </div>
        </div>
    </aside>

    <!-- Comparison Modal (<dialog> Top-Layer with Overscroll Containment) -->
    <dialog x-ref="compareDialog"
            id="compare-modal-dialog"
            closedby="any"
            aria-labelledby="compare-modal-title"
            @close="onDialogClose()"
            class="m-auto w-[min(96vw,64rem)] max-h-[88vh] p-0 rounded-2xl bg-white dark:bg-gray-900 text-navy-900 dark:text-gray-100 border border-gray-200 dark:border-gray-800 shadow-2xl overscroll-contain backdrop:overflow-hidden backdrop:overscroll-contain backdrop:bg-navy-950/65 backdrop:backdrop-blur-sm">

        <div class="flex flex-col max-h-[88vh] overflow-hidden">
            <!-- Modal Header -->
            <header class="flex items-center justify-between gap-4 px-5 py-4 sm:px-6 border-b border-gray-100 dark:border-gray-800 bg-white dark:bg-gray-900 shrink-0">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-widest text-emerald-700 dark:text-emerald-400">Roomify Side-by-Side</p>
                    <h1 id="compare-modal-title" class="font-serif text-2xl sm:text-3xl font-normal text-navy-900 dark:text-white tracking-tight">
                        Perbandingan <span class="italic text-emerald-700 dark:text-emerald-400">Hotel</span>
                    </h1>
                </div>

                <button type="button"
                        autofocus
                        @click="closeModal()"
                        aria-label="Tutup modal perbandingan"
                        class="w-9 h-9 rounded-full border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-navy-900 dark:hover:text-white flex items-center justify-center transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                    <i class="fa-solid fa-xmark text-base" aria-hidden="true"></i>
                </button>
            </header>

            <!-- Modal Body with Scrollable Comparison Table -->
            <div class="flex-1 overflow-y-auto overscroll-contain p-4 sm:p-6">
                <div tabindex="0"
                     role="region"
                     aria-labelledby="compare-table-caption"
                     class="overflow-x-auto rounded-2xl border border-gray-100 dark:border-gray-800 focus-visible:outline-2 focus-visible:outline-emerald-600">
                    <table class="w-full min-w-[580px] border-separate border-spacing-0 text-left text-sm">
                        <caption id="compare-table-caption" class="sr-only">
                            Tabel perbandingan harga, rating, skor semantik, jarak landmark, dan fasilitas hotel di Medan
                        </caption>
                        <thead>
                            <tr>
                                <th scope="col" class="sticky left-0 top-0 z-20 w-40 min-w-[9.5rem] bg-gray-50 dark:bg-gray-800 p-4 border-b border-r border-gray-100 dark:border-gray-700 text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300 align-bottom">
                                    Kriteria
                                </th>
                                <template x-for="item in items" :key="'head-' + item.id">
                                    <th scope="col" class="sticky top-0 z-10 min-w-[12.5rem] bg-gray-50 dark:bg-gray-800 p-4 border-b border-gray-100 dark:border-gray-700 align-top">
                                        <div class="space-y-2.5">
                                            <div class="relative aspect-[4/3] w-full max-w-[11rem] rounded-xl overflow-hidden bg-gray-200 dark:bg-gray-700">
                                                <img :src="item.foto || '{{ asset('images/placeholder.svg') }}'"
                                                     :alt="item.nama"
                                                     width="320"
                                                     height="240"
                                                     loading="lazy"
                                                     class="w-full h-full object-cover">
                                            </div>
                                            <div class="flex items-start justify-between gap-2">
                                                <a :href="item.url || ('/hotel/' + item.id)"
                                                   x-text="item.nama"
                                                   class="font-bold text-sm text-navy-900 dark:text-white hover:text-emerald-700 dark:hover:text-emerald-400 leading-snug line-clamp-2 focus-visible:outline-2 focus-visible:outline-emerald-600 rounded"></a>
                                                <button type="button"
                                                        @click="remove(item.id)"
                                                        :aria-label="'Hapus ' + item.nama"
                                                        class="shrink-0 w-7 h-7 rounded-full border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-500 hover:text-rose-600 hover:border-rose-300 flex items-center justify-center transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-emerald-600">
                                                    <i class="fa-solid fa-trash-can text-[11px]" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </th>
                                </template>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Row 1: Harga -->
                            <tr>
                                <th scope="row" class="sticky left-0 z-[5] bg-white dark:bg-gray-900 p-3.5 border-b border-r border-gray-100 dark:border-gray-800 text-xs font-semibold text-gray-700 dark:text-gray-300 align-top">
                                    Tarif / Malam
                                </th>
                                <template x-for="item in items" :key="'price-' + item.id">
                                    <td class="p-3.5 border-b border-gray-100 dark:border-gray-800 align-top">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span x-text="formatRp(item.harga)"
                                                  :class="Number(item.harga) > 0 ? 'font-bold text-base text-navy-900 dark:text-white' : 'text-xs font-medium text-gray-500 dark:text-gray-400'"></span>
                                            <span x-show="lowestPrice() !== null && Number(item.harga) === lowestPrice()"
                                                  class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 dark:bg-emerald-950/70 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                                Termurah
                                            </span>
                                        </div>
                                    </td>
                                </template>
                            </tr>

                            <!-- Row 2: Bintang & Rating -->
                            <tr>
                                <th scope="row" class="sticky left-0 z-[5] bg-white dark:bg-gray-900 p-3.5 border-b border-r border-gray-100 dark:border-gray-800 text-xs font-semibold text-gray-700 dark:text-gray-300 align-top">
                                    Bintang &amp; Rating
                                </th>
                                <template x-for="item in items" :key="'rating-' + item.id">
                                    <td class="p-3.5 border-b border-gray-100 dark:border-gray-800 align-top">
                                        <div class="flex flex-wrap items-center gap-2 text-xs">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-navy-900 text-amber-300 font-semibold" x-show="Number(item.bintang) > 0">
                                                <i class="fa-solid fa-star text-[10px]" aria-hidden="true"></i>
                                                <span x-text="item.bintang + ' Bintang'"></span>
                                            </span>
                                            <span class="inline-flex items-center gap-1 font-semibold text-navy-900 dark:text-gray-200" x-show="item.rating">
                                                <i class="fa-solid fa-award text-emerald-600 dark:text-emerald-400 text-[11px]" aria-hidden="true"></i>
                                                <span x-text="item.rating + ' / 5'"></span>
                                            </span>
                                            <span x-show="!Number(item.bintang) && !item.rating" class="text-gray-500 dark:text-gray-400">-</span>
                                        </div>
                                    </td>
                                </template>
                            </tr>

                            <!-- Row 3: Skor Kecocokan Semantik -->
                            <tr>
                                <th scope="row" class="sticky left-0 z-[5] bg-white dark:bg-gray-900 p-3.5 border-b border-r border-gray-100 dark:border-gray-800 text-xs font-semibold text-gray-700 dark:text-gray-300 align-top">
                                    Kecocokan Semantik
                                </th>
                                <template x-for="item in items" :key="'match-' + item.id">
                                    <td class="p-3.5 border-b border-gray-100 dark:border-gray-800 align-top">
                                        <div class="space-y-1.5 max-w-[12rem]">
                                            <div class="flex items-center justify-between gap-2 text-xs">
                                                <span class="font-bold text-emerald-700 dark:text-emerald-400" x-text="item.matchScore ? (item.matchScore + '%') : '-'"></span>
                                                <span x-show="highestMatch() !== null && Number(item.matchScore) === highestMatch()"
                                                      class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-700 text-white">
                                                    Terbaik
                                                </span>
                                            </div>
                                            <progress :value="Number(item.matchScore || 0)"
                                                      max="100"
                                                      :aria-label="'Kecocokan semantik ' + item.nama + ' ' + (item.matchScore || 0) + ' persen'"
                                                      class="w-full h-2 block accent-emerald-600 dark:accent-emerald-500"></progress>
                                        </div>
                                    </td>
                                </template>
                            </tr>

                            <!-- Row 4: Landmark Terdekat -->
                            <tr>
                                <th scope="row" class="sticky left-0 z-[5] bg-white dark:bg-gray-900 p-3.5 border-b border-r border-gray-100 dark:border-gray-800 text-xs font-semibold text-gray-700 dark:text-gray-300 align-top">
                                    Landmark RDF
                                </th>
                                <template x-for="item in items" :key="'lm-' + item.id">
                                    <td class="p-3.5 border-b border-gray-100 dark:border-gray-800 align-top">
                                        <div class="flex flex-wrap gap-1.5">
                                            <span x-show="item.primaryBadge"
                                                  class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                                <span aria-hidden="true">📍</span>
                                                <span x-text="item.primaryBadge"></span>
                                            </span>
                                            <span x-show="item.walkBadge"
                                                  class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-blue-50 dark:bg-blue-950/60 text-blue-800 dark:text-blue-300 border border-blue-200 dark:border-blue-800">
                                                <span aria-hidden="true">🚶</span>
                                                <span x-text="item.walkBadge"></span>
                                            </span>
                                            <span x-show="!item.primaryBadge && !item.walkBadge" class="text-xs text-gray-500 dark:text-gray-400">Area Medan</span>
                                        </div>
                                    </td>
                                </template>
                            </tr>

                            <!-- Row 5: Fasilitas -->
                            <tr>
                                <th scope="row" class="sticky left-0 z-[5] bg-white dark:bg-gray-900 p-3.5 border-b border-r border-gray-100 dark:border-gray-800 text-xs font-semibold text-gray-700 dark:text-gray-300 align-top">
                                    Fasilitas
                                </th>
                                <template x-for="item in items" :key="'fac-' + item.id">
                                    <td class="p-3.5 border-b border-gray-100 dark:border-gray-800 align-top">
                                        <div class="flex flex-wrap gap-1.5" x-show="Array.isArray(item.fasilitas) && item.fasilitas.length > 0">
                                            <template x-for="fac in item.fasilitas" :key="fac">
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-medium bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300">
                                                    <i class="fa-solid fa-check text-emerald-600 dark:text-emerald-400 text-[9px]" aria-hidden="true"></i>
                                                    <span x-text="fac"></span>
                                                </span>
                                            </template>
                                        </div>
                                        <span x-show="!Array.isArray(item.fasilitas) || item.fasilitas.length === 0" class="text-xs text-gray-500 dark:text-gray-400">Info tidak tersedia</span>
                                    </td>
                                </template>
                            </tr>

                            <!-- Row 6: Alamat & Provenance -->
                            <tr>
                                <th scope="row" class="sticky left-0 z-[5] bg-white dark:bg-gray-900 p-3.5 border-b border-r border-gray-100 dark:border-gray-800 text-xs font-semibold text-gray-700 dark:text-gray-300 align-top">
                                    Lokasi &amp; Sumber
                                </th>
                                <template x-for="item in items" :key="'addr-' + item.id">
                                    <td class="p-3.5 border-b border-gray-100 dark:border-gray-800 align-top text-xs text-gray-600 dark:text-gray-400 space-y-1.5">
                                        <p x-text="item.alamat || 'Medan, Sumatera Utara'" class="leading-relaxed"></p>
                                        <p x-show="item.dataSource" class="text-[11px] font-medium text-emerald-700 dark:text-emerald-400" x-text="item.dataSource"></p>
                                    </td>
                                </template>
                            </tr>

                            <!-- Row 7: Aksi -->
                            <tr>
                                <th scope="row" class="sticky left-0 z-[5] bg-white dark:bg-gray-900 p-3.5 border-r border-gray-100 dark:border-gray-800 text-xs font-semibold text-gray-700 dark:text-gray-300 align-middle">
                                    Detail
                                </th>
                                <template x-for="item in items" :key="'act-' + item.id">
                                    <td class="p-3.5 align-middle">
                                        <a :href="item.url || ('/hotel/' + item.id)"
                                           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold shadow-sm transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                                            <span>Lihat Hotel</span>
                                            <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                                        </a>
                                    </td>
                                </template>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Modal Footer -->
            <footer class="flex items-center justify-between gap-3 px-5 py-3.5 sm:px-6 border-t border-gray-100 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/60 shrink-0">
                <span class="text-xs text-gray-600 dark:text-gray-400">
                    Menampilkan <strong class="text-navy-900 dark:text-white" x-text="items.length"></strong> dari maksimal 3 hotel
                </span>
                <div class="flex items-center gap-2">
                    <button type="button"
                            @click="clearAll()"
                            class="px-4 py-2 rounded-full text-xs font-semibold text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-emerald-600">
                        Hapus Semua
                    </button>
                    <button type="button"
                            @click="closeModal()"
                            class="px-5 py-2 rounded-full text-xs font-semibold bg-navy-900 hover:bg-navy-800 dark:bg-emerald-700 dark:hover:bg-emerald-600 text-white transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-emerald-600">
                        Tutup
                    </button>
                </div>
            </footer>
        </div>
    </dialog>
</div>
