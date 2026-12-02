# FASE 0 — Triage & Akar Penyebab Masalah (M1–M6)

Branch: `feat/demo-ready` (dari HEAD `61de41a`) · Guard awal: `COUNT(*) roomify.bookings = 559`

## Bukti Triage (0.1–0.3)
- **0.1 (`/hotel/hotel-077/book` tanpa JS)**: HTTP 200; HTML mengandung `idempotency_key` (`has_idempotency_key=1`) dan `room_type` (`has_room_type=1`). Namun layout masih memuat Alpine.js dari CDN (`has_alpine_cdn=1`) dan `x-cloak` (`has_x_cloak=1`).
- **0.2 (`laravel.log` & `FusekiClient`)**: Ditemukan log berulang `local.WARNING: Fuseki tidak tersedia, memakai fallback hotels_complete.json`. Dari 209 hotel di `semantic/scrape/hotels_complete.json`, hanya 203 yang memiliki array `rooms` (6 hotel tidak memiliki `rooms`), serta belum ada sinyal health indicator (`live` vs `fallback`) di controller/UI.
- **0.3 (Alpine CDN + SRI)**: `resources/views/layouts/app.blade.php:154` dan `resources/views/search/index.blade.php:128` memuat `https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js` dengan SRI. Bila CDN diblokir (Brave Shields/adblock) atau offline, `Alpine` gagal dimuat sehingga seluruh panel `x-show`/`x-cloak` hilang/beku tanpa jejak, sementara `node_modules/alpinejs` dan `resources/js/app.js` sudah tersedia.

## Akar Penyebab M1–M6 (0.4)

| Kode | Gejala | Akar Penyebab |
| :--- | :--- | :--- |
| **M1** | `/hotel/{id}/book`: panel formulir tampak kosong & angka `"3"` nyasar di stepper | Panel wizard bergantung penuh pada Alpine CDN (bila terblokir/gagal boot, `x-show`/`x-cloak` menyembunyikan panel). Selain itu pada stepper `booking/form.blade.php`, Langkah 1–2 memakai `<button>` dengan lingkaran angka yang berubah menjadi ikon centang via Alpine, sedangkan Langkah 3 memakai `<div>` statis tanpa `aria-current="step"` statis/konsisten. |
| **M2** | Log `Fuseki tidak tersedia, memakai fallback hotels_complete.json` berulang & kamar kosong saat Fuseki mati | 6 dari 209 hotel di `semantic/scrape/hotels_complete.json` tidak memiliki `rooms`, dan ketika `BookingController::showForm` mendapat kamar kosong langsung melakukan redirect balik ke detail hotel. Belum ada layanan auto-start/health check Fuseki. |
| **M3** | Alpine dari CDN + SRI rawan diblokir Brave Shields / offline | Layout `app.blade.php` dan `search/index.blade.php` masih mengandalkan `cdn.jsdelivr.net` alih-alih bundle Vite lokal (`resources/js/app.js` → `public/build/`). |
| **M4** | `/search`: badge `"Terv…"` ter-truncate, kartu padat (13 elemen), skor semantik muncul tanpa konteks, jarak pribadi muncul tanpa izin GPS, harga kurang menonjol | Row provenance memakai `truncate` di sebelah checkbox `"Bandingkan"`; kartu menampilkan badge berlebih (verified stay, provenance, 2 landmark, fasilitas, match bar, GPS badge) bahkan saat user tidak mencari/memilih landmark/fasilitas, dan skor semantik belum memiliki popover rincian bobot `35/35/30`. |
| **M5** | `/msbd` Seksi 08 (Events) & Seksi 09 (Partisi) menampilkan `"Tidak ada data"` | `MsbdDemoController` mengkueri `information_schema.EVENTS` dan `information_schema.PARTITIONS` memakai koneksi default `roomify_app` (least privilege) yang tidak memiliki hak lihat terhadap metadata event & partisi. |
| **M6** | Kontras dark mode belum konsisten di beberapa permukaan | Beberapa teks sekunder (`text-gray-400`/`text-gray-500` pada latar `gray-800`/`gray-900` atau `gray-50`) dan komponen seperti `live-clock-bar.blade.php` / `search/index.blade.php` masih berada di bawah rasio kontras WCAG AA 4.5:1. |
