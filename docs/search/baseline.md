# Baseline Audit Pencarian Roomify (FASE S0)

Dokumen ini mencatat arsitektur pencarian eksisting sebelum peningkatan kualitas pencarian NLP/semantik pada fase S1–S10.

## 1. Alur Data Eksisting

```
HTTP GET /search
  └─ SearchController@index(Request $request)
       ├─ Baca query & filter eksplisit (q, landmark, facilities[], price_min, price_max/max_price, star, rating/min_rating, with_price/has_price, sort, user_lat, user_lng)
       ├─ extractTermsAndFilters($q)
       │    ├─ Cek nama landmark persis (str_contains terhadap 24 landmark FusekiClient::LANDMARKS) -> isi landmark jika kosong
       │    ├─ Tokenisasi berbasis whitespace setelah membuang stop words kecil
       │    ├─ Cek SYNONYMS (8 entri statis: kolam/pool, sarapan/breakfast, gym/fitness, parkir, wifi)
       │    └─ Fuzzy mentah: levenshtein() pada token panjang >= 4 terhadap semua nama hotel + landmark tiap request (tanpa cache)
       ├─ SparqlBuilder::build(400) -> SELECT ?h ?nama ?alamat ?rating ?starRating ?harga ?foto ?desc ?lat ?lng
       ├─ FusekiClient::select($sparql) -> bila gagal fallback ke storage/app/hotels_complete.json
       ├─ Query tambahan ke Fuseki: fasilitas per hotel (GROUP_CONCAT ?facLabel), landmark terdekat, daftar 24 landmark
       ├─ Hitung jarak user (jarak_km) bila user_lat & user_lng dikirim; merge rating/jumlah ulasan DB via Review::cachedAllHotelStats()
       └─ Render resources/views/search/index.blade.php

HTTP GET /suggest?q=...
  └─ SearchController@suggest(Request $request)
       ├─ Minimum panjang 3 karakter (kurang dari 3 -> JSON [])
       ├─ Query SELECT DISTINCT ?nama semua hotel ke Fuseki setiap request
       ├─ Pencocokan substring (mb_stripos) + fallback levenshtein() pada nama lengkap hotel
       └─ Kembalikan array string JSON datar maks 5 item (tanpa tipe, skor, atau did-you-mean)
```

## 2. Parameter yang Diterima Endpoint `/search`

| Parameter | Alias | Tipe / Contoh | Perilaku di `SearchController@index` |
|---|---|---|---|
| `q` | — | string bebas | Diekstrak di `extractTermsAndFilters()` menjadi `terms[]`, `landmark` (bila kosong), dan `facilities[]`. |
| `landmark` | — | string nama persis | Menerapkan `?h roomify:nearLandmark ?lmf . ?lmf roomify:name "..."` via `SparqlBuilder::landmark()`. |
| `facilities[]` | — | array ID (`fac-wifi`, dll) | Menerapkan `?h roomify:hasFacility roomify:<id>` untuk setiap nilai lewat `SparqlBuilder::facility()`. |
| `price_max` | `max_price` | integer (> 0) | Menerapkan `FILTER(?harga <= ...)` via `SparqlBuilder::maxPrice()`. |
| `price_min` | — | integer (> 0) | Menerapkan `FILTER(?harga >= ...)` via `SparqlBuilder::minPrice()`. |
| `rating` | `min_rating` | float (> 0) | Menerapkan `FILTER(?rating >= ...)` via `SparqlBuilder::minRating()`. |
| `star` | — | integer (> 0) | Menerapkan `FILTER(?starRating >= ...)` via `SparqlBuilder::minStar()`. |
| `with_price` | `has_price` | boolean/string | Menerapkan `FILTER(BOUND(?harga) && ?harga > 0)`. |
| `sort` | — | string (`termurah`, `rating`, `jarak`, dll) | Mengatur `ORDER BY` pada `SparqlBuilder::sort()`. |
| `user_lat`, `user_lng` | — | float | Menghitung `jarak_km` Haversine dari posisi pengguna jika keduanya valid. |

## 3. Bentuk Kueri SPARQL yang Dihasilkan (`SparqlBuilder`)

Contoh pola kueri inti dari `App\Services\SparqlBuilder::build(400)`:

```sparql
PREFIX roomify: <https://roomify.example/ontology#>

SELECT ?h ?nama ?alamat ?rating ?starRating ?harga ?foto ?desc ?lat ?lng
WHERE {
  ?h a roomify:Hotel ;
     roomify:name ?nama .
  OPTIONAL { ?h roomify:address ?alamat }
  OPTIONAL { ?h roomify:rating ?rating }
  OPTIONAL { ?h roomify:starRating ?starRating }
  OPTIONAL { ?h roomify:startPrice ?harga }
  OPTIONAL { ?h roomify:description ?desc }
  OPTIONAL { ?h roomify:latitude ?lat }
  OPTIONAL { ?h roomify:longitude ?lng }
  OPTIONAL {
    SELECT ?h (SAMPLE(?photoUrl) AS ?foto) WHERE {
      ?h roomify:hasPhoto ?p . ?p roomify:photoUrl ?photoUrl
    } GROUP BY ?h
  }
  # Ditambahkan sesuai filter:
  # ?h roomify:hasFacility roomify:<id> .
  # ?h roomify:nearLandmark ?lmf . ?lmf roomify:name "<nama>" .
  # FILTER(CONTAINS(LCASE(?nama), '...') || CONTAINS(LCASE(?alamat), '...') || CONTAINS(LCASE(?desc), '...'))
}
GROUP BY ?h ?nama ?alamat ?rating ?starRating ?harga ?foto ?desc ?lat ?lng
ORDER BY DESC(?rating)
LIMIT 400
```

Referensi kueri semantik demonstrasi juga tersimpan di `semantic/rdf/queries/demo_queries.sparql` (5 kueri contoh: filter fasilitas+harga+rating, pencarian nama jalan di `?alamat`, daftar kamar hotel, agregasi jumlah fasilitas, dan hotel dekat landmark).

## 4. Daftar Kelemahan Baseline

1. **Tidak ada normalisasi singkatan Indonesia & Unicode**: kueri seperti `jl. merdeka`, `jln maimun`, `gg. melati`, `no. 10`, atau karakter kutip/tanda hubung non-ASCII gagal menyamai `Jalan Merdeka` atau `Nomor`.
2. **Deteksi landmark rapuh**: hanya mengecek `str_contains` terhadap nama lengkap persis 24 landmark (`Istana Maimun` harus utuh, sehingga `maimun` atau typo `amimun` gagal memicu filter landmark).
3. **Pencocokan fuzzy lemah & mahal**: memakai `levenshtein()` PHP mentah (tidak mengenali transposisi satu operasi seperti Damerau-Levenshtein), tidak memakai ambang adaptif berbasis panjang kata maupun perbandingan trigram, dan melakukan lookup ulang semua nama hotel dari Fuseki setiap request tanpa cache kamus.
4. **Sinonim fasilitas terbatas**: hanya 8 pasang statis (`SYNONYMS`), belum mencakup variasi seperti `wi-fi`, `internet`, `swimming`, `fitness` secara terstruktur bersama daftar fasilitas lengkap ontologi.
5. **Resolusi entitas diam-diam & tidak transparan**: saat landmark terdeteksi di teks bebas, filter diterapkan secara diam-diam tanpa chip "Terdeteksi: Landmark ..." atau opsi "Cari sebagai teks biasa", dan tidak ada pesan koreksi ejaan ("Menampilkan hasil untuk ...").
6. **Endpoint `/suggest` belum bertipe & belum punya rate limit**: mengembalikan array string datar maks 5 nama hotel saja (bukan objek bertipe hotel/landmark/facility/street), tidak ada *did-you-mean*, tidak ada caching kamus, dan belum ada pembatasan laju (*rate limit*).
7. **Peringkat statis**: belum ada komponen skor gabungan yang dapat dikonfigurasi (exact/prefix/fuzzy/entity/rating/distance) maupun mode inspeksi `?explain=1`.
8. **Hardening literal SPARQL minimal**: `SparqlBuilder` hanya memakai `addslashes()`, belum membersihkan karakter kontrol, newline/CR/tab, atau membatasi panjang input kueri mentah.

## 5. Pengukuran Latensi Baseline (Sebelum S1–S10)

Diukur in-process terhadap Laravel HTTP Kernel (10 kali pengulangan per endpoint, Fuseki tidak aktif -> jalur fallback aktif):

- `/suggest?q=sak`: `min=2.41ms`, `p50=2.70ms`, `p95=284.41ms` (ekor tinggi karena percobaan koneksi Fuseki saat belum ada cache kamus)
- `/search?q=sakura`: `min=11.20ms`, `p50=11.71ms`, `p95=57.41ms`
- `/search?q=dekat+usu+kolam`: `min=10.16ms`, `p50=11.10ms`, `p95=13.04ms`
