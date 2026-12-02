@php
    $roomsList = array_values($hotel['kamar'] ?? []);
    $defaultRoom = old('room_type', request('room')) ?: ($roomsList[0]['tipe'] ?? '');
    $matchedRoom = collect($roomsList)->firstWhere('tipe', $defaultRoom) ?? ($roomsList[0] ?? null);
    $initialPrice = (int) (old('room_price') ?: ($matchedRoom['harga'] ?? 0));

    $initialStep = 1;
    if (isset($errors) && $errors->any()) {
        if ($errors->has('consent')) {
            $initialStep = 3;
        } elseif ($errors->hasAny(['name', 'no_ktp', 'email', 'phone', 'special_requests'])) {
            $initialStep = 2;
        } else {
            $initialStep = 1;
        }
    }
@endphp

<x-app-layout nav-active="search">
    <x-slot name="title">Checkout 3 Langkah: {{ $hotel['nama'] }} — Roomify</x-slot>
    <x-slot name="description">Lengkapi pemesanan kamar di {{ $hotel['nama'] }} dalam 3 langkah mudah dengan rincian harga transparan termasuk pajak 11%.</x-slot>

    <div x-data="roomifyCheckoutForm({
            step: {{ $initialStep }},
            holdKey: @js('roomify_hold_until_' . ($idempotencyKey ?? 'default')),
            roomType: @js($defaultRoom),
            roomPrice: {{ $initialPrice }},
            checkin: @js(old('checkin', $checkin)),
            checkout: @js(old('checkout', $checkout)),
            guests: {{ (int) old('guests', $guests) }},
            guestName: @js(old('name', Auth::user()?->name ?? '')),
            noKtp: @js(old('no_ktp', '')),
            guestEmail: @js(old('email', Auth::user()?->email ?? '')),
            guestPhone: @js(old('phone', '')),
            specialRequests: @js(old('special_requests', ''))
        })"
        class="bg-gray-50 dark:bg-gray-950 min-h-screen py-8 sm:py-10">

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <!-- Breadcrumb -->
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-xs text-gray-600 dark:text-gray-400">
                <a href="{{ url('/') }}" class="hover:text-emerald-700 dark:hover:text-emerald-400 transition-colors">Beranda</a>
                <i class="fa-solid fa-chevron-right text-[9px] text-gray-400" aria-hidden="true"></i>
                <a href="{{ url('/search') }}" class="hover:text-emerald-700 dark:hover:text-emerald-400 transition-colors">Cari Hotel</a>
                <i class="fa-solid fa-chevron-right text-[9px] text-gray-400" aria-hidden="true"></i>
                <a href="{{ route('hotel.detail', $id) }}" class="hover:text-emerald-700 dark:hover:text-emerald-400 transition-colors truncate max-w-[200px]">{{ $hotel['nama'] }}</a>
                <i class="fa-solid fa-chevron-right text-[9px] text-gray-400" aria-hidden="true"></i>
                <span class="text-emerald-700 dark:text-emerald-400 font-semibold">Checkout</span>
            </nav>

            <!-- 3-Step Checkout Progress Bar -->
            <nav aria-label="Progres Checkout 3 Langkah" class="bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-2xl p-4 sm:p-5 shadow-sm">
                <ol class="grid grid-cols-3 gap-3 sm:gap-6">
                    <li :aria-current="step === 1 ? 'step' : null">
                        <button type="button"
                                @click="goToStep(1)"
                                class="w-full text-left flex items-center gap-3 p-2.5 rounded-xl transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-emerald-600"
                                :class="step === 1 ? 'bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800' : 'hover:bg-gray-50 dark:hover:bg-gray-800/60'">
                            <span class="w-8 h-8 rounded-full text-xs font-bold flex items-center justify-center shrink-0"
                                  :class="step >= 1 ? 'bg-emerald-700 text-white' : 'bg-gray-200 dark:bg-gray-800 text-gray-600'">
                                <span x-show="step <= 1">1</span>
                                <i x-show="step > 1" x-cloak class="fa-solid fa-check text-[11px]" aria-hidden="true"></i>
                            </span>
                            <span class="min-w-0">
                                <span class="block text-[10px] uppercase tracking-wider font-semibold text-emerald-700 dark:text-emerald-400">Langkah 1</span>
                                <span class="block text-xs sm:text-sm font-bold text-navy-900 dark:text-white truncate">Pilih Kamar</span>
                            </span>
                        </button>
                    </li>
                    <li :aria-current="step === 2 ? 'step' : null">
                        <button type="button"
                                @click="if (step >= 2) goToStep(2); else goToStep(2);"
                                class="w-full text-left flex items-center gap-3 p-2.5 rounded-xl transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-emerald-600"
                                :class="step === 2 ? 'bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800' : 'hover:bg-gray-50 dark:hover:bg-gray-800/60'">
                            <span class="w-8 h-8 rounded-full text-xs font-bold flex items-center justify-center shrink-0"
                                  :class="step >= 2 ? 'bg-emerald-700 text-white' : 'bg-gray-200 dark:bg-gray-800 text-gray-600 dark:text-gray-400'">
                                <span x-show="step <= 2">2</span>
                                <i x-show="step > 2" x-cloak class="fa-solid fa-check text-[11px]" aria-hidden="true"></i>
                            </span>
                            <span class="min-w-0">
                                <span class="block text-[10px] uppercase tracking-wider font-semibold text-gray-500 dark:text-gray-400" :class="step === 2 && '!text-emerald-700 dark:!text-emerald-400'">Langkah 2</span>
                                <span class="block text-xs sm:text-sm font-bold text-navy-900 dark:text-white truncate">Data Tamu</span>
                            </span>
                        </button>
                    </li>
                    <li :aria-current="step === 3 ? 'step' : null">
                        <div class="w-full flex items-center gap-3 p-2.5 rounded-xl"
                             :class="step === 3 ? 'bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800' : ''">
                            <span class="w-8 h-8 rounded-full text-xs font-bold flex items-center justify-center shrink-0"
                                  :class="step === 3 ? 'bg-emerald-700 text-white' : 'bg-gray-200 dark:bg-gray-800 text-gray-600 dark:text-gray-400'">
                                3
                            </span>
                            <span class="min-w-0">
                                <span class="block text-[10px] uppercase tracking-wider font-semibold text-gray-500 dark:text-gray-400" :class="step === 3 && '!text-emerald-700 dark:!text-emerald-400'">Langkah 3</span>
                                <span class="block text-xs sm:text-sm font-bold text-navy-900 dark:text-white truncate">Konfirmasi</span>
                            </span>
                        </div>
                    </li>
                </ol>
            </nav>

            <!-- B2: 15-Minute Room-Hold Countdown Banner (Linked to evt_expire_unpaid) -->
            <div role="status" aria-live="polite" aria-atomic="true" class="sr-only" x-text="holdAnnouncement"></div>

            <div x-show="!holdExpired"
                 :class="holdSeconds <= 180 ? 'bg-amber-50 dark:bg-amber-950/50 border-amber-300 dark:border-amber-700 text-amber-900 dark:text-amber-200' : 'bg-emerald-50/80 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800 text-emerald-900 dark:text-emerald-200'"
                 class="rounded-2xl border p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 transition-colors motion-reduce:transition-none">
                <div class="flex items-start gap-3">
                    <span class="w-9 h-9 rounded-full flex items-center justify-center shrink-0"
                          :class="holdSeconds <= 180 ? 'bg-amber-200/70 dark:bg-amber-900/70 text-amber-800 dark:text-amber-200' : 'bg-emerald-100 dark:bg-emerald-900/70 text-emerald-700 dark:text-emerald-300'">
                        <i class="fa-solid fa-hourglass-half" aria-hidden="true"></i>
                    </span>
                    <div class="text-xs sm:text-sm">
                        <p class="font-bold">Tahanan Kamar Sementara (15 Menit)</p>
                        <p class="text-xs opacity-90 mt-0.5">
                            Kamar dikunci untuk sesi checkout Anda. Bila belum dibayar sesuai jadwal sistem (<code class="font-mono">evt_expire_unpaid</code>), alokasi dilepas otomatis.
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0 self-start sm:self-center">
                    <span class="px-3.5 py-1.5 rounded-full font-mono text-sm font-bold tabular-nums bg-white dark:bg-gray-900 border border-current/20 shadow-xs"
                          x-text="formatHoldTime()">15:00</span>
                </div>
            </div>

            <div x-show="holdExpired"
                 x-cloak
                 role="alert"
                 class="rounded-2xl border border-rose-300 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/50 text-rose-900 dark:text-rose-200 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start gap-3">
                    <span class="w-10 h-10 rounded-full bg-rose-100 dark:bg-rose-900/60 text-rose-700 dark:text-rose-300 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i>
                    </span>
                    <div class="text-xs sm:text-sm">
                        <p class="font-bold">Tahanan kamar berakhir</p>
                        <p class="text-xs opacity-90 mt-0.5">
                            Batas waktu penahanan kamar 15 menit telah habis sehingga kamar dilepas kembali (<code class="font-mono">evt_expire_unpaid</code>). Anda dapat memulai tahanan baru atau memilih kamar lain.
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <button type="button"
                            @click="refreshRoomHold()"
                            class="px-4 py-2 rounded-full bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-emerald-600">
                        Perbarui Tahanan 15 Menit
                    </button>
                    <a href="{{ route('hotel.detail', $id) }}"
                       class="px-4 py-2 rounded-full border border-rose-300 dark:border-rose-700 text-rose-800 dark:text-rose-200 hover:bg-rose-100 dark:hover:bg-rose-900/40 text-xs font-semibold transition-colors">
                        Pilih Ulang Kamar
                    </a>
                </div>
            </div>

            @if (isset($errors) && $errors->any())
                <div role="alert" class="bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 rounded-2xl p-4 flex items-start gap-3">
                    <i class="fa-solid fa-circle-exclamation text-rose-600 dark:text-rose-400 mt-0.5 shrink-0" aria-hidden="true"></i>
                    <ul class="text-sm text-rose-800 dark:text-rose-200 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div x-show="stepError !== ''" x-cloak role="alert" class="bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 rounded-2xl p-4 flex items-center gap-3 text-sm text-amber-900 dark:text-amber-200 font-medium">
                <i class="fa-solid fa-triangle-exclamation text-amber-600 dark:text-amber-400 shrink-0" aria-hidden="true"></i>
                <span x-text="stepError"></span>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
                <!-- LEFT: Hotel Card & Sticky 11% Price Breakdown -->
                <aside aria-label="Ringkasan hotel dan harga" class="lg:col-span-1 space-y-6 lg:sticky lg:top-28 lg:self-start">
                    <!-- Hotel Snapshot -->
                    <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800 overflow-hidden">
                        <div class="relative aspect-[16/10] bg-gray-100 dark:bg-gray-800 overflow-hidden">
                            <img src="{{ asset($hotel['foto']) }}"
                                 alt="{{ $hotel['nama'] }}"
                                 width="800"
                                 height="500"
                                 class="w-full h-full object-cover"
                                 onerror="this.src='{{ asset('images/placeholder.svg') }}'">
                            <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-t from-navy-950/80 via-navy-950/20 to-transparent"></div>
                            <div class="absolute bottom-4 left-4 right-4">
                                @if(!empty($hotel['starRating']))
                                    <div class="flex gap-0.5 mb-1">
                                        @for ($s = 1; $s <= 5; $s++)
                                            <i class="fa-solid fa-star text-xs {{ $s <= $hotel['starRating'] ? 'text-amber-400' : 'text-gray-400' }}" aria-hidden="true"></i>
                                        @endfor
                                    </div>
                                @endif
                                <h2 class="font-serif text-xl text-white leading-tight">{{ $hotel['nama'] }}</h2>
                            </div>
                        </div>
                        <div class="p-5 space-y-2.5 text-xs text-gray-600 dark:text-gray-300">
                            <p class="flex items-start gap-2">
                                <i class="fa-solid fa-location-dot text-emerald-600 dark:text-emerald-400 mt-0.5 shrink-0" aria-hidden="true"></i>
                                <span>{{ $hotel['alamat'] }}</span>
                            </p>
                            <p class="flex items-center gap-2 font-medium text-emerald-700 dark:text-emerald-400">
                                <i class="fa-solid fa-clock-rotate-left shrink-0" aria-hidden="true"></i>
                                <span>Check-in 14:00 WIB &bull; Check-out 12:00 WIB</span>
                            </p>
                            @if(\App\Services\FusekiClient::isFallbackActive())
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800 font-semibold">
                                    <i class="fa-solid fa-database text-[10px]" aria-hidden="true"></i>
                                    <span>data cadangan</span>
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Sticky Price Breakdown (Subtotal + Pajak 11% = fn_hitung_total) -->
                    <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800 p-6 space-y-4">
                        <h3 class="font-serif text-xl text-navy-900 dark:text-white flex items-center gap-2">
                            <i class="fa-solid fa-receipt text-emerald-600 dark:text-emerald-400 text-base" aria-hidden="true"></i>
                            <span>Rincian Harga Transparan</span>
                        </h3>

                        <dl class="space-y-2.5 text-xs sm:text-sm">
                            <div class="flex justify-between items-center gap-2">
                                <dt class="text-gray-600 dark:text-gray-400">Tipe Kamar</dt>
                                <dd class="font-semibold text-navy-900 dark:text-white text-right" x-text="roomType || '—'"></dd>
                            </div>
                            <div class="flex justify-between items-center gap-2">
                                <dt class="text-gray-600 dark:text-gray-400">Tarif / Malam</dt>
                                <dd class="font-semibold text-navy-900 dark:text-white tabular-nums" x-text="formatRp(roomPrice)"></dd>
                            </div>
                            <div class="flex justify-between items-center gap-2">
                                <dt class="text-gray-600 dark:text-gray-400">Durasi Menginap</dt>
                                <dd class="font-semibold text-navy-900 dark:text-white tabular-nums" x-text="nights() + ' malam'"></dd>
                            </div>
                            <div class="pt-2.5 border-t border-dashed border-gray-200 dark:border-gray-700 flex justify-between items-center gap-2">
                                <dt class="text-gray-700 dark:text-gray-300 font-medium">Subtotal Kamar</dt>
                                <dd class="font-semibold text-navy-900 dark:text-white tabular-nums" id="summary-subtotal" x-text="formatRp(subtotal())"></dd>
                            </div>
                            <div class="flex justify-between items-center gap-2">
                                <dt class="text-gray-600 dark:text-gray-400">Pajak &amp; Layanan (11%)</dt>
                                <dd class="font-semibold text-navy-900 dark:text-white tabular-nums" id="summary-tax" x-text="formatRp(tax())"></dd>
                            </div>
                            <div class="pt-3 border-t border-gray-200 dark:border-gray-700 flex justify-between items-baseline gap-2">
                                <dt class="font-bold text-navy-900 dark:text-white">Total Pembayaran</dt>
                                <dd class="font-serif text-2xl text-emerald-700 dark:text-emerald-400 tabular-nums" id="summary-total" x-text="formatRp(total())"></dd>
                            </div>
                        </dl>

                        <p class="text-[11px] text-gray-500 dark:text-gray-400 flex items-start gap-1.5 leading-relaxed">
                            <i class="fa-solid fa-circle-info text-emerald-600 dark:text-emerald-400 mt-0.5 shrink-0" aria-hidden="true"></i>
                            <span>Total final dihitung konsisten oleh fungsi database <code class="font-mono">fn_hitung_total(harga, malam, 0.11)</code>.</span>
                        </p>
                    </div>
                </aside>

                <!-- RIGHT: 3-Step Checkout Wizard Form -->
                <div class="lg:col-span-2">
                    <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800 p-6 sm:p-8">
                        <div class="mb-6 pb-5 border-b border-gray-100 dark:border-gray-800">
                            <span class="text-xs font-semibold uppercase tracking-widest text-emerald-700 dark:text-emerald-400">Reservasi Resmi Roomify</span>
                            <h1 class="font-serif text-3xl sm:text-4xl font-normal text-navy-900 dark:text-white tracking-tight mt-1">
                                Formulir <span class="italic text-emerald-700 dark:text-emerald-400">Pemesanan Kamar</span>
                            </h1>
                        </div>

                        <form action="{{ route('booking.store') }}"
                              method="POST"
                              id="bookingForm"
                              aria-label="Formulir checkout 3 langkah"
                              @submit="handleFinalSubmit($event)">
                            @csrf
                            <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey ?? session('checkout_idempotency_key') }}">
                            <input type="hidden" name="hotel_id" value="{{ $id }}">
                            <input type="hidden" name="hotel_name" value="{{ $hotel['nama'] }}">
                            <input type="hidden" name="hotel_foto" value="{{ $hotel['foto'] }}">
                            <input type="hidden" name="room_price" id="hidden_room_price" :value="roomPrice">

                            <!-- ================= STEP 1: KAMAR & TANGGAL ================= -->
                            <div x-show="step === 1" class="space-y-6">
                                <h2 id="step-1-heading" tabindex="-1" class="font-serif text-2xl text-navy-900 dark:text-white focus:outline-none">
                                    1. Pilih Tipe Kamar &amp; Jadwal Menginap
                                </h2>

                                <fieldset class="space-y-3">
                                    <legend class="text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-2">
                                        Tipe Kamar Tersedia <span class="text-rose-600" aria-hidden="true">*</span>
                                    </legend>

                                    @if(!empty($roomsList))
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5" id="room-cards">
                                            @foreach($roomsList as $idx => $kamar)
                                                @php $rType = $kamar['tipe']; $rPrice = (int) $kamar['harga']; @endphp
                                                <label @click="selectRoom(@js($rType), {{ $rPrice }})"
                                                       :class="roomType === @js($rType) ? 'border-emerald-600 bg-emerald-50/70 dark:bg-emerald-950/50 ring-1 ring-emerald-600' : 'border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800/60 hover:border-emerald-400'"
                                                       class="room-card cursor-pointer border-2 rounded-2xl p-4 transition-all motion-reduce:transition-none block focus-within:ring-2 focus-within:ring-emerald-600">
                                                    <input type="radio"
                                                           name="room_type"
                                                           value="{{ $rType }}"
                                                           x-model="roomType"
                                                           @change="selectRoom(@js($rType), {{ $rPrice }})"
                                                           class="sr-only"
                                                           {{ $defaultRoom === $rType ? 'checked' : '' }}
                                                           required>
                                                    <div class="flex justify-between items-start gap-3">
                                                        <div>
                                                            <p class="font-bold text-navy-900 dark:text-white text-sm">{{ $rType }}</p>
                                                            <p class="text-xs text-gray-600 dark:text-gray-400 mt-0.5">
                                                                <i class="fa-solid fa-user-group mr-1 text-emerald-600 dark:text-emerald-400" aria-hidden="true"></i>
                                                                Maks {{ $kamar['kapasitas'] }} tamu
                                                            </p>
                                                        </div>
                                                        <div class="text-right shrink-0">
                                                            <p class="text-emerald-700 dark:text-emerald-400 font-bold text-sm tabular-nums">Rp {{ number_format($rPrice, 0, ',', '.') }}</p>
                                                            <p class="text-[11px] text-gray-500 dark:text-gray-400">/malam</p>
                                                        </div>
                                                    </div>
                                                    <div class="mt-2.5 flex items-center gap-1.5 text-xs font-semibold text-emerald-700 dark:text-emerald-400" x-show="roomType === @js($rType)">
                                                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                                        <span>Kamar Dipilih</span>
                                                    </div>
                                                </label>
                                            @endforeach
                                        </div>
                                    @endif
                                </fieldset>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                    <div class="p-3.5 rounded-2xl bg-gray-50 dark:bg-gray-800/70 border border-gray-200 dark:border-gray-700 space-y-1.5">
                                        <div class="flex items-center justify-between gap-2">
                                            <label for="checkin" class="text-xs font-semibold uppercase tracking-wider text-navy-900 dark:text-gray-200">
                                                Check-in <span class="text-rose-600" aria-hidden="true">*</span>
                                            </label>
                                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-emerald-700 text-white">14.00 WIB</span>
                                        </div>
                                        <input type="date"
                                               id="checkin"
                                               name="checkin"
                                               x-model="checkin"
                                               @change="onCheckinChange()"
                                               min="{{ date('Y-m-d') }}"
                                               required
                                               class="w-full min-h-[48px] px-3 py-2 rounded-xl bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 text-sm text-navy-900 dark:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                                    </div>

                                    <div class="p-3.5 rounded-2xl bg-gray-50 dark:bg-gray-800/70 border border-gray-200 dark:border-gray-700 space-y-1.5">
                                        <div class="flex items-center justify-between gap-2">
                                            <label for="checkout" class="text-xs font-semibold uppercase tracking-wider text-navy-900 dark:text-gray-200">
                                                Check-out <span class="text-rose-600" aria-hidden="true">*</span>
                                            </label>
                                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-navy-800 text-white">12.00 WIB</span>
                                        </div>
                                        <input type="date"
                                               id="checkout"
                                               name="checkout"
                                               x-ref="checkoutInput"
                                               x-model="checkout"
                                               min="{{ date('Y-m-d', strtotime('+1 day')) }}"
                                               required
                                               class="w-full min-h-[48px] px-3 py-2 rounded-xl bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 text-sm text-navy-900 dark:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                                    </div>

                                    <div class="p-3.5 rounded-2xl bg-gray-50 dark:bg-gray-800/70 border border-gray-200 dark:border-gray-700 space-y-1.5">
                                        <div class="flex items-center justify-between gap-2">
                                            <label for="guests" class="text-xs font-semibold uppercase tracking-wider text-navy-900 dark:text-gray-200">
                                                Tamu <span class="text-rose-600" aria-hidden="true">*</span>
                                            </label>
                                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-gray-200 dark:bg-gray-700 text-navy-900 dark:text-gray-200">Kapasitas</span>
                                        </div>
                                        <input type="number"
                                               id="guests"
                                               name="guests"
                                               x-model.number="guests"
                                               min="1"
                                               max="20"
                                               required
                                               class="w-full min-h-[48px] px-3 py-2 rounded-xl bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 text-sm text-navy-900 dark:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                                    </div>
                                </div>

                                <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex flex-wrap items-center justify-between gap-3">
                                    <a href="{{ route('hotel.detail', $id) }}"
                                       class="px-5 py-3 rounded-full border border-gray-200 dark:border-gray-700 text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-200 hover:border-emerald-500 transition-colors focus-visible:outline-2 focus-visible:outline-emerald-600">
                                        &larr; Kembali ke Hotel
                                    </a>
                                    <button type="button"
                                            @click="goToStep(2)"
                                            class="px-6 py-3 rounded-full bg-emerald-700 hover:bg-emerald-800 text-white text-xs sm:text-sm font-semibold shadow-sm inline-flex items-center gap-2 transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                                        <span>Lanjut ke Data Tamu</span>
                                        <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- ================= STEP 2: DATA TAMU ================= -->
                            <div x-show="step === 2" x-cloak class="space-y-6">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h2 id="step-2-heading" tabindex="-1" class="font-serif text-2xl text-navy-900 dark:text-white focus:outline-none">
                                        2. Data Pemesan &amp; Kontak Voucher
                                    </h2>
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-800 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 px-3 py-1 rounded-full">
                                        <i class="fa-solid fa-lock" aria-hidden="true"></i> Data Terenkripsi
                                    </span>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div class="sm:col-span-2 space-y-1.5">
                                        <label for="guest_name" class="block text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                            Nama Lengkap (Sesuai KTP) <span class="text-rose-600" aria-hidden="true">*</span>
                                        </label>
                                        <input type="text"
                                               id="guest_name"
                                               name="name"
                                               x-ref="nameInput"
                                               x-model="guestName"
                                               autocomplete="name"
                                               enterkeyhint="next"
                                               required
                                               placeholder="Masukkan nama lengkap sesuai kartu identitas"
                                               class="w-full min-h-[48px] px-4 py-2.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 text-base sm:text-sm text-navy-900 dark:text-white placeholder-gray-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                                    </div>

                                    <div class="sm:col-span-2 space-y-1.5">
                                        <label for="no_ktp" class="block text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                            Nomor KTP / NIK (16 Digit)
                                            <span class="normal-case font-medium text-emerald-700 dark:text-emerald-400 ml-1">(Opsional &mdash; ditunjukkan saat check-in)</span>
                                        </label>
                                        <input type="text"
                                               id="no_ktp"
                                               name="no_ktp"
                                               x-ref="ktpInput"
                                               x-model="noKtp"
                                               inputmode="numeric"
                                               maxlength="16"
                                               minlength="16"
                                               pattern="[0-9]{16}"
                                               autocomplete="off"
                                               autocorrect="off"
                                               autocapitalize="none"
                                               spellcheck="false"
                                               enterkeyhint="next"
                                               aria-describedby="nik-hint"
                                               placeholder="Contoh: 1271012345678901 (opsional)"
                                               class="w-full min-h-[48px] px-4 py-2.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 text-base sm:text-sm font-mono tracking-wider text-navy-900 dark:text-white placeholder-gray-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                                        <p id="nik-hint" class="text-[11px] text-gray-500 dark:text-gray-400">
                                            Opsional saat memesan; wajib ditunjukkan saat check-in di resepsionis hotel. Jika diisi, NIK disimpan terenkripsi.
                                        </p>
                                    </div>

                                    <div class="space-y-1.5">
                                        <label for="guest_email" class="block text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                            Email Aktif <span class="text-rose-600" aria-hidden="true">*</span>
                                        </label>
                                        <input type="email"
                                               id="guest_email"
                                               name="email"
                                               x-ref="emailInput"
                                               x-model="guestEmail"
                                               autocomplete="email"
                                               autocorrect="off"
                                               autocapitalize="none"
                                               spellcheck="false"
                                               enterkeyhint="next"
                                               aria-describedby="email-hint"
                                               required
                                               placeholder="email@contoh.com"
                                               class="w-full min-h-[48px] px-4 py-2.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 text-base sm:text-sm text-navy-900 dark:text-white placeholder-gray-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                                        <p id="email-hint" class="text-[11px] text-gray-500 dark:text-gray-400">E-voucher &amp; akses cek pemesanan dikirim ke sini.</p>
                                    </div>

                                    <div class="space-y-1.5">
                                        <label for="guest_phone" class="block text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                            Nomor Telepon / WhatsApp <span class="text-rose-600" aria-hidden="true">*</span>
                                        </label>
                                        <input type="tel"
                                               id="guest_phone"
                                               name="phone"
                                               x-ref="phoneInput"
                                               x-model="guestPhone"
                                               autocomplete="tel"
                                               enterkeyhint="next"
                                               required
                                               placeholder="08xxxxxxxxxx"
                                               class="w-full min-h-[48px] px-4 py-2.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 text-base sm:text-sm text-navy-900 dark:text-white placeholder-gray-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                                    </div>

                                    <div class="sm:col-span-2 space-y-1.5">
                                        <label for="special_requests" class="block text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                            Permintaan Khusus <span class="normal-case font-normal text-gray-500">(opsional)</span>
                                        </label>
                                        <textarea id="special_requests"
                                                  name="special_requests"
                                                  rows="3"
                                                  x-model="specialRequests"
                                                  placeholder="Contoh: Kamar bebas asap rokok, lantai tinggi, check-in lebih awal jika tersedia."
                                                  class="w-full px-4 py-2.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 text-base sm:text-sm text-navy-900 dark:text-white placeholder-gray-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600"></textarea>
                                    </div>
                                </div>

                                <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex flex-wrap items-center justify-between gap-3">
                                    <button type="button"
                                            @click="goToStep(1)"
                                            enterkeyhint="previous"
                                            class="px-5 py-3 rounded-full border border-gray-200 dark:border-gray-700 text-xs sm:text-sm font-semibold text-navy-900 dark:text-gray-200 hover:border-emerald-500 transition-colors focus-visible:outline-2 focus-visible:outline-emerald-600">
                                        &larr; Kembali ke Kamar
                                    </button>
                                    <button type="button"
                                            @click="goToStep(3)"
                                            class="px-6 py-3 rounded-full bg-emerald-700 hover:bg-emerald-800 text-white text-xs sm:text-sm font-semibold shadow-sm inline-flex items-center gap-2 transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                                        <span>Tinjau &amp; Konfirmasi</span>
                                        <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- ================= STEP 3: KONFIRMASI & CONSENT ================= -->
                            <div x-show="step === 3" x-cloak class="space-y-6">
                                <h2 id="step-3-heading" tabindex="-1" class="font-serif text-2xl text-navy-900 dark:text-white focus:outline-none">
                                    3. Tinjau Ringkasan &amp; Konfirmasi
                                </h2>

                                <div class="p-5 rounded-2xl bg-gray-50 dark:bg-gray-800/70 border border-gray-200 dark:border-gray-700 grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs sm:text-sm">
                                    <div>
                                        <span class="text-[11px] uppercase tracking-wider font-semibold text-gray-500 dark:text-gray-400 block">Kamar &amp; Tamu</span>
                                        <p class="font-bold text-navy-900 dark:text-white mt-0.5" x-text="roomType || '—'"></p>
                                        <p class="text-gray-600 dark:text-gray-300 mt-0.5"><span x-text="nights()"></span> malam &bull; <span x-text="guests"></span> tamu</p>
                                    </div>
                                    <div>
                                        <span class="text-[11px] uppercase tracking-wider font-semibold text-gray-500 dark:text-gray-400 block">Jadwal Menginap</span>
                                        <p class="font-semibold text-navy-900 dark:text-white mt-0.5">Check-in: <span x-text="checkin"></span> (14:00 WIB)</p>
                                        <p class="font-semibold text-navy-900 dark:text-white mt-0.5">Check-out: <span x-text="checkout"></span> (12:00 WIB)</p>
                                    </div>
                                    <div>
                                        <span class="text-[11px] uppercase tracking-wider font-semibold text-gray-500 dark:text-gray-400 block">Pemesan</span>
                                        <p class="font-bold text-navy-900 dark:text-white mt-0.5" x-text="guestName || '—'"></p>
                                        <p class="text-gray-600 dark:text-gray-300 mt-0.5" x-text="(guestEmail || '—') + ' • ' + (guestPhone || '—')"></p>
                                    </div>
                                    <div>
                                        <span class="text-[11px] uppercase tracking-wider font-semibold text-gray-500 dark:text-gray-400 block">Identitas Check-in</span>
                                        <p class="text-navy-900 dark:text-white mt-0.5" x-text="noKtp ? 'NIK disertakan (disimpan terenkripsi)' : 'KTP/NIK akan ditunjukkan saat check-in'"></p>
                                    </div>
                                </div>

                                <div class="p-4 rounded-2xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50/50 dark:bg-emerald-950/30">
                                    <label for="consent" class="flex items-start gap-3 cursor-pointer">
                                        <input type="checkbox"
                                               name="consent"
                                               id="consent"
                                               value="1"
                                               required
                                               {{ old('consent') ? 'checked' : '' }}
                                               class="mt-0.5 w-5 h-5 accent-emerald-600 dark:accent-emerald-500 rounded cursor-pointer shrink-0">
                                        <span class="text-xs sm:text-sm text-gray-700 dark:text-gray-200 leading-relaxed">
                                            Saya menyetujui <a href="{{ url('/terms-of-service') }}" target="_blank" rel="noopener" class="text-emerald-700 dark:text-emerald-400 hover:underline font-semibold">Syarat &amp; Ketentuan</a>,
                                            <a href="{{ url('/privacy-policy') }}" target="_blank" rel="noopener" class="text-emerald-700 dark:text-emerald-400 hover:underline font-semibold">Kebijakan Privasi</a>, dan
                                            <a href="{{ url('/refund-policy') }}" target="_blank" rel="noopener" class="text-emerald-700 dark:text-emerald-400 hover:underline font-semibold">Kebijakan Refund</a> Roomify. Saya memahami bahwa e-KTP/NIK asli wajib ditunjukkan saat check-in (14.00 WIB).
                                        </span>
                                    </label>
                                </div>

                                <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex flex-wrap items-center justify-between gap-3">
                                    <button type="button"
                                            @click="goToStep(2)"
                                            enterkeyhint="previous"
                                            class="px-5 py-3 rounded-full border border-gray-200 dark:border-gray-700 text-xs sm:text-sm font-semibold text-navy-900 dark:text-gray-200 hover:border-emerald-500 transition-colors focus-visible:outline-2 focus-visible:outline-emerald-600">
                                        &larr; Kembali ke Data Tamu
                                    </button>
                                    <button type="submit"
                                            id="submitBtn"
                                            :disabled="submitting || holdExpired"
                                            class="px-6 py-3.5 rounded-full bg-emerald-700 hover:bg-emerald-800 disabled:opacity-60 text-white text-xs sm:text-sm font-semibold shadow-sm inline-flex items-center gap-2 transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                                        <i class="fa-solid fa-credit-card" aria-hidden="true"></i>
                                        <span x-text="submitting ? 'Memproses Pesanan...' : ('Konfirmasi & Bayar (' + formatRp(total()) + ')')"></span>
                                        <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        window.roomifyCheckoutForm = function (cfg) {
            return {
                step: cfg.step || 1,
                submitting: false,
                holdKey: cfg.holdKey,
                holdSeconds: 900,
                holdExpired: false,
                holdTimer: null,
                holdAnnouncement: '',
                roomType: cfg.roomType || '',
                roomPrice: Number(cfg.roomPrice) || 0,
                checkin: cfg.checkin || '',
                checkout: cfg.checkout || '',
                guests: Number(cfg.guests) || 1,
                guestName: cfg.guestName || '',
                noKtp: cfg.noKtp || '',
                guestEmail: cfg.guestEmail || '',
                guestPhone: cfg.guestPhone || '',
                specialRequests: cfg.specialRequests || '',
                stepError: '',
                init() {
                    this.initRoomHold();
                },
                initRoomHold() {
                    let deadline = Date.now() + 900000;
                    try {
                        const saved = sessionStorage.getItem(this.holdKey);
                        if (saved) {
                            const parsed = parseInt(saved, 10);
                            if (!Number.isNaN(parsed)) deadline = parsed;
                        } else {
                            sessionStorage.setItem(this.holdKey, String(deadline));
                        }
                    } catch (e) {}
                    this.startHoldTicker(deadline);
                },
                startHoldTicker(deadline) {
                    if (this.holdTimer) clearInterval(this.holdTimer);
                    let warnedThreeMin = false;
                    const tick = () => {
                        const diff = Math.max(0, Math.floor((deadline - Date.now()) / 1000));
                        this.holdSeconds = diff;
                        if (diff > 0 && diff <= 180 && !warnedThreeMin) {
                            warnedThreeMin = true;
                            this.holdAnnouncement = 'Perhatian: tahanan kamar tersisa 3 menit.';
                        }
                        if (diff <= 0) {
                            this.holdExpired = true;
                            this.holdAnnouncement = 'Tahanan kamar berakhir. Silakan muat ulang tahanan 15 menit baru atau pilih kamar lain.';
                            clearInterval(this.holdTimer);
                            this.holdTimer = null;
                        }
                    };
                    tick();
                    this.holdTimer = setInterval(tick, 1000);
                },
                refreshRoomHold() {
                    const newDeadline = Date.now() + 900000;
                    this.holdExpired = false;
                    this.holdSeconds = 900;
                    this.holdAnnouncement = 'Tahanan kamar diperbarui selama 15 menit.';
                    try {
                        sessionStorage.setItem(this.holdKey, String(newDeadline));
                    } catch (e) {}
                    this.startHoldTicker(newDeadline);
                },
                formatHoldTime() {
                    const mins = String(Math.floor(this.holdSeconds / 60)).padStart(2, '0');
                    const secs = String(this.holdSeconds % 60).padStart(2, '0');
                    return mins + ':' + secs;
                },
                selectRoom(type, price) {
                    this.roomType = type;
                    this.roomPrice = Number(price) || 0;
                    this.stepError = '';
                },
                onCheckinChange() {
                    if (!this.checkin) return;
                    const d = new Date(this.checkin);
                    d.setDate(d.getDate() + 1);
                    const minCo = d.toISOString().split('T')[0];
                    const coEl = this.$refs.checkoutInput;
                    if (coEl) coEl.min = minCo;
                    if (!this.checkout || this.checkout <= this.checkin) {
                        this.checkout = minCo;
                    }
                },
                nights() {
                    if (!this.checkin || !this.checkout) return 0;
                    const d1 = new Date(this.checkin);
                    const d2 = new Date(this.checkout);
                    const diff = Math.round((d2 - d1) / 86400000);
                    return Math.max(0, Number.isNaN(diff) ? 0 : diff);
                },
                subtotal() {
                    return (Number(this.roomPrice) || 0) * this.nights();
                },
                tax() {
                    return Math.round(this.subtotal() * 0.11);
                },
                total() {
                    return this.subtotal() + this.tax();
                },
                formatRp(val) {
                    return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
                },
                goToStep(target) {
                    this.stepError = '';
                    if (target > this.step) {
                        if (this.step === 1) {
                            if (!this.roomType || Number(this.roomPrice) <= 0) {
                                this.stepError = 'Pilih tipe kamar terlebih dahulu untuk melanjutkan.';
                                return;
                            }
                            if (!this.checkin || !this.checkout || this.nights() < 1) {
                                this.stepError = 'Tanggal check-out wajib minimal 1 hari setelah tanggal check-in.';
                                return;
                            }
                        }
                        if (this.step === 2 || target === 3) {
                            const fields = [this.$refs.nameInput, this.$refs.ktpInput, this.$refs.emailInput, this.$refs.phoneInput].filter(Boolean);
                            for (const f of fields) {
                                if (!f.checkValidity()) {
                                    this.step = 2;
                                    this.$nextTick(() => {
                                        f.reportValidity();
                                        f.focus();
                                    });
                                    return;
                                }
                            }
                        }
                    }
                    this.step = target;
                    this.$nextTick(() => {
                        const heading = document.getElementById('step-' + target + '-heading');
                        if (heading) heading.focus();
                        window.scrollTo({
                            top: 0,
                            behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth'
                        });
                    });
                },
                handleFinalSubmit(e) {
                    if (this.holdExpired) {
                        e.preventDefault();
                        this.stepError = 'Tahanan kamar berakhir. Klik "Perbarui Tahanan 15 Menit" untuk melanjutkan.';
                        return;
                    }
                    const form = e.target;
                    const firstInvalid = form.querySelector(':invalid');
                    if (firstInvalid) {
                        e.preventDefault();
                        if (['room_type', 'checkin', 'checkout', 'guests'].includes(firstInvalid.name)) {
                            this.step = 1;
                        } else if (['name', 'no_ktp', 'email', 'phone', 'special_requests'].includes(firstInvalid.name)) {
                            this.step = 2;
                        } else {
                            this.step = 3;
                        }
                        this.$nextTick(() => {
                            firstInvalid.reportValidity();
                            firstInvalid.focus();
                        });
                        return;
                    }
                    this.submitting = true;
                }
            };
        };
    </script>
    @endpush
</x-app-layout>
