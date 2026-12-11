# Dokumentasi Pipeline Pencarian Semantik & NLP — Roomify

Pencarian hotel Roomify menggabungkan pra-pemrosesan bahasa Indonesia (normalisasi singkatan, kamus berversi, pencocokan fuzzy Damerau-Levenshtein + trigram, resolusi entitas & niat) dengan kueri SPARQL pada Apache Jena Fuseki (serta fallback terkendali ke `hotels_complete.json` saat Fuseki tidak tersedia).

---

## 1. Diagram Pipeline Pencarian

```mermaid
flowchart LR
    Q["Input Kueri Pengguna (?q=...)"] --> N["1. QueryNormalizer<br/>(NFKC, lowercase, singkatan ID)"]
    N --> L["2. Lexicon<br/>(Cache 60 mnt, versi key)"]
    N --> F["3. FuzzyMatcher<br/>(Damerau-Levenshtein + trigram)"]
    L --> F
    F --> E["4. EntityResolver<br/>(Niat, Landmark, Fasilitas, Jalan, Hotel)"]
    E --> S["5. SparqlBuilder + FusekiClient<br/>(Escaping aman, timeout, fallback)"]
    S --> R["6. SearchRanker<br/>(Bobot gabungan + ?explain=1)"]
    R --> UI["7. Search UI / /suggest<br/>(Chip entitas, did-you-mean, empty state)"]
```

Alur ringkas:
1. **`app/Services/Search/QueryNormalizer.php`**: Normalisasi Unicode NFKC, lowercase, pembersihan tanda baca berlebih, batas panjang (`120` karakter / `12` token), dan ekspansi singkatan Indonesia (`jl` → `jalan`, `gg` → `gang`, `no` → `nomor`, `km` → `kilometer`, `komp` → `komplek`, `apt` → `apartemen`, `sim` → `simpang`).
2. **`app/Services/Search/Lexicon.php`**: Membangun kamus terindeks dari Fuseki (atau fallback JSON) untuk 5 tipe entitas (`hotel`, `landmark`, `facility`, `city`, `street`) dengan TTL cache 60 menit dan kunci berversi.
3. **`app/Services/Search/FuzzyMatcher.php`**: Mencocokkan kandidat dengan ambang adaptif (panjang `<= 3`: exact/prefix saja; `4–6`: edit distance `<= 1`; `>= 7`: edit distance `<= 2`), memprioritaskan `exact > prefix > fuzzy`, serta cache hasil 5 menit.
4. **`app/Services/Search/EntityResolver.php`**: Mendeteksi niat (`hotel_search`, `landmark_nearby`, `facility_search`, `address_search`), frasa pemicu (`dekat`, `di sekitar`, `near`, `sekitar`), koreksi ejaan (`corrected_from`), dan kata kunci sisa (`residual_query`).
5. **`app/Services/SparqlBuilder.php` & `app/Services/FusekiClient.php`**: Melakukan escaping literal SPARQL (backslash, kutip, newline, tab; menolak karakter kontrol) dan fallback terkendali disertai penanda `"data cadangan"`.
6. **`app/Services/Search/SearchRanker.php`**: Menghitung skor gabungan yang dapat dikonfigurasi (`exact*3 + prefix*2 + fuzzy*1.2 + entity_match*2 + rating_normal*0.5 + distance_inverse*1`) dan menampilkan rincian skor pada `?explain=1` (khusus lingkungan `local`).

---

## 2. Daftar Flag Konfigurasi (`config/search.php` & `.env`)

| Env Variable | Default | Fungsi |
| :--- | :--- | :--- |
| `SEARCH_FUZZY_ENABLED` | `true` | Mengaktifkan/mematikan pencocokan fuzzy (`FuzzyMatcher`) |
| `SEARCH_ENTITY_RESOLUTION` | `true` | Mengaktifkan/mematikan resolusi entitas & niat otomatis (`EntityResolver`) |
| `SEARCH_MAX_EDIT_DISTANCE` | `2` | Batas maksimum jarak edit Damerau-Levenshtein |
| `SEARCH_LEXICON_TTL` | `3600` | Lama cache kamus `Lexicon` dalam detik (60 menit) |
| `SEARCH_SUGGEST_LIMIT` | `8` | Jumlah maksimum item yang dikembalikan endpoint `/suggest` |
| `SEARCH_MAX_QUERY_LENGTH` | `120` | Panjang maksimum input kueri (karakter) |
| `SEARCH_MAX_TOKENS` | `12` | Jumlah token maksimum per kueri |
| `SEARCH_POPULAR_CACHE_TTL` | `60` | Cache hasil pencarian populer dalam detik |
| `SEARCH_FUZZY_CACHE_TTL` | `300` | Cache hasil `FuzzyMatcher` per kueri dalam detik (5 menit) |
| `SEARCH_LEXICON_MAX_PER_TYPE` | `500` | Batas kandidat maksimum per tipe entitas pada kamus |
| `SEARCH_SUGGEST_RATE_LIMIT` | `30` | Batas rate-limit `/suggest` (permintaan per menit per sesi/IP) |
| `SEARCH_WEIGHT_EXACT` | `3.0` | Bobot kecocokan persis pada `SearchRanker` |
| `SEARCH_WEIGHT_PREFIX` | `2.0` | Bobot kecocokan prefix pada `SearchRanker` |
| `SEARCH_WEIGHT_FUZZY` | `1.2` | Bobot kecocokan fuzzy pada `SearchRanker` |
| `SEARCH_WEIGHT_ENTITY` | `2.0` | Bobot kecocokan entitas pada `SearchRanker` |
| `SEARCH_WEIGHT_RATING` | `0.5` | Bobot rating ternormalisasi pada `SearchRanker` |
| `SEARCH_WEIGHT_DISTANCE` | `1.0` | Bobot kedekatan jarak (inverse distance) pada `SearchRanker` |

Seluruh fitur dapat dimatikan seketika tanpa perubahan kode dengan menyetel `SEARCH_FUZZY_ENABLED=false` dan `SEARCH_ENTITY_RESOLUTION=false`.

---

## 3. Cara Menambah Singkatan & Sinonim

Semua kamus ekstensi tersentralisasi di [`config/search.php`](../../config/search.php):
- **Menambah singkatan alamat/istilah Indonesia**: tambahkan pasangan ke array `'abbreviations'`, misalnya `'psr' => 'pasar'`.
- **Menambah frasa pemicu kedekatan**: tambahkan ke array `'trigger_phrases'`, misalnya `'bersebelahan dengan'`.
- **Menambah sinonim fasilitas**: tambahkan ke array `'synonyms'` di bawah URI fasilitas target (contoh `'fac-wifi' => ['wifi', 'wi-fi', 'internet', 'hotspot']`).
- **Menambah alias landmark**: tambahkan ke `'landmark_aliases'` (atau entri lengkap ke `'extra_landmarks'`).

Setelah mengubah `config/search.php`, jalankan `php artisan config:clear` dan flush kamus (lihat bagian berikutnya).

---

## 4. Cara Build & Flush Kamus (`Lexicon`)

```bash
# Menghapus cache kamus dengan menaikkan nomor versi kunci
php artisan search:lexicon:flush

# Membangun ulang kamus secara langsung dari Fuseki / fallback
php artisan search:lexicon:build
```

**Metrik terukur saat `search:lexicon:build` (11 Des 2026):**
- Total entri kamus: **407 entri** (`hotel: 209`, `landmark: 25`, `facility: 21`, `city: 57`, `street: 95`)
- Waktu bangun kamus: **111.09 ms**
- Latensi terukur endpoint:
  - `/suggest?q=sakuraa` (warm cache p95): **8.66 ms** (cold: `177.68 ms`)
  - `/search?q=dekat+usu+kolam` (warm cache p95): **38.18 ms** (cold: `142.22 ms`)
  - `/search?q=maimun` (warm cache p95): **14.32 ms** (cold: `52.91 ms`)

---

## 5. Keterbatasan yang Tersisa

1. **Tidak menggunakan model embedding/LLM di jalur pencarian**: Sinonim di luar daftar `config/search.php` (mis. frasa bebas yang tidak ada di `synonyms`/`landmark_aliases`) belum otomatis dipetakan secara semantik.
2. **Kata sangat pendek (`<= 3` karakter)**: Sengaja dibatasi hanya pada pencocokan exact/prefix guna mencegah false-positive pada kata pendek (pengecualian khusus diberikan untuk alias eksplisit seperti `usu`).
3. **Ketersediaan Fuseki**: Jika Apache Jena Fuseki mati, sistem tetap berjalan menggunakan fallback `semantic/scrape/hotels_complete.json` (menampilkan banner *"data cadangan"*), namun data kamar/atribut dinamis hanya sebaik salinan snapshot JSON tersebut.
4. **Mode `?explain=1`**: Rincian skor per hasil hanya diaktifkan ketika `app()->environment('local')` agar tidak membocorkan detail pembobotan internal di lingkungan produksi.
