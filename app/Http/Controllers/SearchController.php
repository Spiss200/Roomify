<?php

namespace App\Http\Controllers;

use App\Services\FusekiClient;
use App\Services\SparqlBuilder;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    const SYNONYMS = [
        'kolam' => 'fac-kolam-renang', 'pool' => 'fac-kolam-renang', 'renang' => 'fac-kolam-renang',
        'sarapan' => 'fac-sarapan', 'breakfast' => 'fac-sarapan',
        'gym' => 'fac-gym', 'fitness' => 'fac-gym',
        'parkir' => 'fac-parkir', 'parking' => 'fac-parkir',
        'wifi' => 'fac-wifi', 'wi-fi' => 'fac-wifi', 'internet' => 'fac-wifi',
        'ac' => 'fac-ac', 'pendingin' => 'fac-ac',
        'spa' => 'fac-spa', 'pijat' => 'fac-spa', 'massage' => 'fac-spa',
        'restoran' => 'fac-restoran', 'restaurant' => 'fac-restoran', 'resto' => 'fac-restoran',
        'laundry' => 'fac-laundry', 'cuci' => 'fac-laundry',
        'tv' => 'fac-tv', 'televisi' => 'fac-tv',
        'resepsionis' => 'fac-resepsionis-24-jam',
        'bandara' => 'fac-antar-jemput-bandara', 'shuttle' => 'fac-antar-jemput-bandara', 'jemput' => 'fac-antar-jemput-bandara',
        'anak' => 'fac-ramah-anak', 'keluarga' => 'fac-ramah-anak',
        'difabel' => 'fac-akses-kursi-roda', 'wheelchair' => 'fac-akses-kursi-roda',
        'peliharaan' => 'fac-hewan-peliharaan', 'pet' => 'fac-hewan-peliharaan',
        'jacuzzi' => 'fac-hot-tub',
        'kopi' => 'fac-kedai-kopi', 'cafe' => 'fac-kedai-kopi', 'kafe' => 'fac-kedai-kopi',
        'lounge' => 'fac-lounge',
        'minimarket' => 'fac-minimarket',
    ];

    const FACILITY_PHRASES = [
        'antar jemput bandara' => 'fac-antar-jemput-bandara',
        'resepsionis 24 jam'   => 'fac-resepsionis-24-jam',
        'kamar mandi dalam'    => 'fac-kamar-mandi-dalam',
        'akses kursi roda'     => 'fac-akses-kursi-roda',
        'hewan peliharaan'     => 'fac-hewan-peliharaan',
        'kolam renang'         => 'fac-kolam-renang',
        'layanan kamar'        => 'fac-layanan-kamar',
        'kedai kopi'           => 'fac-kedai-kopi',
        'ramah anak'           => 'fac-ramah-anak',
        'hot tub'              => 'fac-hot-tub',
    ];

    const LANDMARK_ALIASES = [
        'usu'         => 'Universitas Sumatera Utara',
        'maimun'      => 'Istana Maimun',
        'mashun'      => 'Masjid Raya Al-Mashun',
        'masjid raya' => 'Masjid Raya Al-Mashun',
        'tjong a fie' => 'Tjong A Fie Mansion',
        'kesawan'     => 'Tjong A Fie Mansion',
        'merdeka'     => 'Lapangan Merdeka',
        'sun plaza'   => 'Sun Plaza Medan',
        'centre point'=> 'Centre Point Mall',
        'velangkanni' => 'Graha Maria Annai Velangkanni',
        'vihara'      => 'Maha Vihara Maitreya',
        'rahmat'      => 'Rahmat Wildlife Museum',
        'cadika'      => 'Taman Cadika',
        'pos bloc'    => 'Pos Bloc Medan',
        'museum sumut'=> 'Museum Negeri Sumatera Utara',
    ];

    public function __construct(protected FusekiClient $fuseki) {}

    public function index(Request $request)
    {
        $q = (string) $request->input('q', '');
        $query = $q;
        $sort = (string) $request->input('sort', 'relevansi');

        $b = new SparqlBuilder();

        // Smart Natural Language & Semantic Attribute/Facility extraction
        $extracted = $this->extractTermsAndFilters($q);
        $semanticSummary = $extracted['summary'];

        foreach ($extracted['facilities'] as $facSlug) {
            $b->facility($facSlug);
        }
        if (!empty($extracted['landmark']) && !$request->filled('landmark')) {
            $request->merge(['landmark' => $extracted['landmark']]);
        }
        if (!empty($extracted['max_price']) && !$request->filled('max_price') && !$request->filled('price_max')) {
            $b->maxPrice($extracted['max_price']);
        }
        if (!empty($extracted['min_price']) && !$request->filled('min_price') && !$request->filled('price_min')) {
            $b->minPrice($extracted['min_price']);
        }
        if (!empty($extracted['min_star']) && !$request->filled('star') && !$request->filled('rating')) {
            $b->minStar($extracted['min_star']);
        }
        if (!empty($extracted['min_rating']) && !$request->filled('min_rating')) {
            $b->minRating($extracted['min_rating']);
        }
        if (!empty($extracted['sort']) && !$request->filled('sort')) {
            $sort = $extracted['sort'];
        }
        $b->sort($sort);

        if (!empty($extracted['terms'])) {
            $b->terms($extracted['terms']);
        } elseif ($q !== '' && empty($semanticSummary)) {
            $b->keyword($q);
        }

        if ($request->filled('max_price'))  $b->maxPrice((int) $request->input('max_price'));
        if ($request->filled('price_max')) $b->maxPrice((int) $request->input('price_max'));
        if ($request->filled('price_min')) $b->minPrice((int) $request->input('price_min'));
        if ($request->filled('min_rating')) $b->minRating((float) $request->input('min_rating'));
        if ($request->filled('star'))       $b->minStar((int) $request->input('star'));
        if ($request->filled('rating'))     $b->minStar((int) $request->input('rating'));
        if ($request->filled('landmark'))   $b->landmark((string) $request->input('landmark'));
        if ($request->boolean('with_price') || $request->input('has_price') === '1') {
            $b->onlyWithPrice();
        }
        foreach ((array) $request->input('facilities', []) as $f) {
            $slug = \Illuminate\Support\Str::slug($f);
            $mapped = self::SYNONYMS[$slug] ?? ('fac-' . $slug);
            $b->facility($mapped);
        }

        // Retrieve up to 400 hotels (entire Medan database of 312 hotels)
        $rows = $this->fuseki->select($b->build(400));

        $p = 'PREFIX roomify: <https://roomify.example/ontology#>';
        $fac = $this->grouped("$p SELECT ?id (GROUP_CONCAT(DISTINCT ?n; separator='|') AS ?v) WHERE {
            ?h roomify:hasFacility ?f . ?f roomify:name ?n .
            BIND(STRAFTER(STR(?h), '#') AS ?id) } GROUP BY ?id");
        $lm = $this->grouped("$p SELECT ?id (GROUP_CONCAT(DISTINCT ?n; separator='|') AS ?v) WHERE {
            ?h roomify:nearLandmark ?l . ?l roomify:name ?n .
            BIND(STRAFTER(STR(?h), '#') AS ?id) } GROUP BY ?id");

        // Retrieve all 24 landmarks via SPARQL
        $landmarks = $this->fuseki->select("$p
            SELECT ?id ?nama ?lat ?lon ?kat ?foto ?rating ?ulasan WHERE {
              ?lm a roomify:Landmark ;
                  roomify:name ?nama ;
                  roomify:latitude ?lat ;
                  roomify:longitude ?lon ;
                  roomify:category ?kat .
              OPTIONAL { ?lm roomify:photoUrl ?foto }
              OPTIONAL { ?lm roomify:rating ?rating }
              OPTIONAL { ?lm roomify:reviewCount ?ulasan }
              BIND(STRAFTER(STR(?lm), '#') AS ?id)
            } ORDER BY DESC(?ulasan)");

        $userLat = $request->filled('user_lat') ? (float)$request->input('user_lat') : null;
        $userLng = $request->filled('user_lng') ? (float)$request->input('user_lng') : null;
        $dbReviewStats = \App\Models\Review::cachedAllHotelStats();

        $hotels = array_map(function ($r) use ($fac, $lm, $userLat, $userLng, $dbReviewStats) {
            $lat = $r['lat'] ?? null;
            $lon = $r['lon'] ?? null;
            $distanceKm = null;
            $distFormatted = null;

            if ($userLat && $userLng && $lat && $lon) {
                $distanceKm = $this->haversineKm($userLat, $userLng, (float)$lat, (float)$lon);
                $distFormatted = $distanceKm < 1 
                    ? round($distanceKm * 1000) . ' m' 
                    : number_format($distanceKm, 1, ',', '.') . ' km';
            }

            $rawPrice = (!empty($r['harga']) && (int)$r['harga'] > 0) ? (int)$r['harga'] : null;
            $hotelStats = $dbReviewStats[$r['id']] ?? null;

            return [
                'id'                     => $r['id'],
                'nama'                   => $r['nama'],
                'alamat'                 => $r['alamat'],
                'bintang'                => $r['star'] ?? null,
                'starRating'             => $r['star'] ?? null,
                'harga'                  => $rawPrice,
                'startPrice'             => $rawPrice,
                'rating'                 => $r['rating'] ?? null,
                'db_rating'              => $hotelStats['avg_rating'] ?? null,
                'verified_reviews_count' => $hotelStats['count'] ?? 0,
                'foto'                   => (!empty($r['foto']) && $r['foto'] !== '') ? $r['foto'] : '/images/placeholder.svg',
                'latitude'               => $lat,
                'longitude'              => $lon,
                'fasilitas'              => $fac[$r['id']] ?? [],
                'landmarks'              => $lm[$r['id']] ?? [],
                'jarak_km'               => $distanceKm,
                'jarak'                  => $distFormatted,
                'dataSource'             => $r['dataSource'] ?? (!empty($rawPrice) ? 'google_maps' : 'osm'),
            ];
        }, $rows);

        // Algoritma Rekomendasi Pintar Roomify:
        // 1. Jika koordinat lokasi user terdeteksi (atau sort 'terdekat' / relevansi), urutkan hotel terdekat dari user
        if ($userLat && $userLng && ($sort === 'terdekat' || $sort === 'relevansi' || empty($request->input('sort')))) {
            usort($hotels, function ($a, $b) {
                if ($a['jarak_km'] === null) return 1;
                if ($b['jarak_km'] === null) return -1;
                return $a['jarak_km'] <=> $b['jarak_km'];
            });
        } elseif ($sort === 'terdekat' && $userLat && $userLng) {
            usort($hotels, function ($a, $b) {
                if ($a['jarak_km'] === null) return 1;
                if ($b['jarak_km'] === null) return -1;
                return $a['jarak_km'] <=> $b['jarak_km'];
            });
        } elseif (empty($q) && ! $request->filled('landmark') && ! $request->filled('star') && ! $request->filled('max_price') && ! $request->filled('price_max') && (! $request->filled('sort') || $sort === 'relevansi')) {
            // 2. Pas tidak ada filter pencarian dan belum ada lokasi GPS: acak (shuffle) agar tampilan segar dan dinamis
            shuffle($hotels);
        }

        $selectedLandmark = (string) $request->input('landmark', '');
        $landmarkInfo = null;
        if ($selectedLandmark) {
            foreach (FusekiClient::LANDMARKS as $lmItem) {
                if (str_contains(strtolower($lmItem['name']), strtolower($selectedLandmark)) || str_contains(strtolower($selectedLandmark), strtolower($lmItem['name']))) {
                    $landmarkInfo = $lmItem;
                    break;
                }
            }
        }

        return view('search.index', compact('hotels', 'landmarks', 'q', 'query', 'selectedLandmark', 'landmarkInfo', 'userLat', 'userLng', 'sort', 'semanticSummary'));
    }

    protected function extractTermsAndFilters(string $q): array
    {
        $clean = mb_strtolower(trim($q));
        if ($clean === '') {
            return [
                'terms'      => [],
                'facilities' => [],
                'landmark'   => null,
                'max_price'  => null,
                'min_price'  => null,
                'min_star'   => null,
                'min_rating' => null,
                'sort'       => null,
                'summary'    => [],
            ];
        }

        $facilities = [];
        $landmark = null;
        $maxPrice = null;
        $minPrice = null;
        $minStar = null;
        $minRating = null;
        $sort = null;
        $summary = [];

        // 1. Price ceiling & floor from natural language
        if (preg_match('/(?:di\s*bawah|dibawah|kurang\s*dari|maks(?:imal)?|max|under|budget|<=?)\s*(?:rp\.?\s*)?([0-9]+(?:[.,][0-9]+)?)\s*(rb|ribu|k|jt|juta)?/iu', $clean, $pm)) {
            $maxPrice = $this->parseMoneyValue($pm[1], $pm[2] ?? '');
            if ($maxPrice > 0) {
                $summary[] = 'Maks Rp ' . number_format($maxPrice, 0, ',', '.');
                $clean = str_replace($pm[0], ' ', $clean);
            }
        }
        if (preg_match('/(?:di\s*atas|diatas|lebih\s*dari|min(?:imal)?|>=?)\s*(?:rp\.?\s*)?([0-9]+(?:[.,][0-9]+)?)\s*(rb|ribu|k|jt|juta)?/iu', $clean, $pmin)) {
            $minPrice = $this->parseMoneyValue($pmin[1], $pmin[2] ?? '');
            if ($minPrice > 0) {
                $summary[] = 'Min Rp ' . number_format($minPrice, 0, ',', '.');
                $clean = str_replace($pmin[0], ' ', $clean);
            }
        }

        // 2. Star & review rating attributes
        if (preg_match('/\bbintang\s*(5|4|3|2|1)\b/iu', $clean, $sm)) {
            $minStar = (int) $sm[1];
            $summary[] = "Bintang >= {$minStar}";
            $clean = str_replace($sm[0], ' ', $clean);
        } elseif (preg_match('/\b(mewah|luxury)\b/iu', $clean, $sm)) {
            $minStar = 5;
            $summary[] = 'Bintang >= 5';
            $clean = str_replace($sm[0], ' ', $clean);
        }
        if (preg_match('/\brating\s*(?:>=?|minimal|min)?\s*([1-5](?:[.,][0-9])?)\b/iu', $clean, $rm)) {
            $minRating = (float) str_replace(',', '.', $rm[1]);
            $summary[] = 'Rating >= ' . number_format($minRating, 1);
            $clean = str_replace($rm[0], ' ', $clean);
        }

        // 3. Intent-based sort
        if (preg_match('/\b(murah|termurah|hemat|terjangkau)\b/iu', $clean)) {
            $sort = 'harga_asc';
            $summary[] = 'Urut Harga Termurah';
        } elseif (preg_match('/\b(terbaik|rating tertinggi|favorit)\b/iu', $clean)) {
            $sort = 'rating';
            $summary[] = 'Urut Rating Tertinggi';
        }

        // 4. Landmark name & alias matching
        foreach (FusekiClient::LANDMARKS as $lm) {
            if (str_contains($clean, strtolower($lm['name']))) {
                $landmark = $lm['name'];
                $summary[] = 'Dekat ' . $lm['name'];
                $clean = str_replace(strtolower($lm['name']), ' ', $clean);
                break;
            }
        }
        if (!$landmark) {
            foreach (self::LANDMARK_ALIASES as $alias => $targetName) {
                if (str_contains($clean, $alias)) {
                    $landmark = $targetName;
                    $summary[] = 'Dekat ' . $targetName;
                    $clean = str_replace($alias, ' ', $clean);
                    break;
                }
            }
        }

        // 5. Multi-word facility phrases
        foreach (self::FACILITY_PHRASES as $phrase => $facSlug) {
            if (str_contains($clean, $phrase)) {
                $facilities[] = $facSlug;
                $summary[] = 'Fasilitas: ' . ucwords($phrase);
                $clean = str_replace($phrase, ' ', $clean);
            }
        }

        $stopWords = [
            'hotel', 'penginapan', 'villa', 'resort', 'homestay', 'kost', 'lodging',
            'yang', 'itu', 'ini', 'di', 'jalan', 'jl', 'jln', 'daerah', 'kawasan',
            'sekitar', 'dekat', 'dkt', 'ada', 'punya', 'dengan', 'berfasilitas', 'fasilitas',
            'mau', 'cari', 'carikan', 'rekomendasi', 'mana', 'nih', 'dong', 'ke',
            'kota', 'medan', 'pada', 'untuk', 'bagus', 'murah', 'mewah', 'paling',
            'tolong', 'terbaik', 'termurah', 'hemat', 'terjangkau', 'favorit', 'bintang', 'rating',
        ];

        $tokens = preg_split('/[\s,]+/', $clean, -1, PREG_SPLIT_NO_EMPTY);
        $terms = [];

        foreach ($tokens as $token) {
            $w = trim($token, ".,!?'\"()[]");
            if ($w === '') continue;

            if (isset(self::SYNONYMS[$w])) {
                $facilities[] = self::SYNONYMS[$w];
                $summary[] = 'Fasilitas: ' . ucfirst($w);
                continue;
            }

            if (!in_array($w, $stopWords, true)) {
                $terms[] = $w;
            }
        }

        return [
            'terms'      => array_values(array_unique($terms)),
            'facilities' => array_values(array_unique($facilities)),
            'landmark'   => $landmark,
            'max_price'  => $maxPrice,
            'min_price'  => $minPrice,
            'min_star'   => $minStar,
            'min_rating' => $minRating,
            'sort'       => $sort,
            'summary'    => array_values(array_unique($summary)),
        ];
    }

    protected function parseMoneyValue(string $numStr, string $unit): ?int
    {
        $normalized = str_replace(',', '.', $numStr);
        $dots = substr_count($normalized, '.');
        if ($dots >= 1 && preg_match('/^\d{1,3}(?:\.\d{3})+$/', $numStr)) {
            $normalized = str_replace('.', '', $numStr);
        }
        $val = (float) $normalized;
        if ($val <= 0) return null;

        $u = mb_strtolower(trim($unit));
        if (in_array($u, ['rb', 'ribu', 'k'], true)) {
            $val *= 1000;
        } elseif (in_array($u, ['jt', 'juta'], true)) {
            $val *= 1000000;
        } elseif ($val < 10000) {
            $val *= 1000;
        }

        return (int) round($val);
    }

    protected function haversineKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);
        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    public function suggest(Request $request)
    {
        $q = mb_strtolower(trim((string) $request->query('q', '')));
        if (mb_strlen($q) < 3) return response()->json([]);

        $rows = $this->fuseki->select(
            'PREFIX roomify: <https://roomify.example/ontology#>
             SELECT ?nama WHERE { ?h a roomify:Hotel ; roomify:name ?nama }'
        );

        $out = [];
        foreach ($rows as $r) {
            if (str_contains(mb_strtolower($r['nama']), $q)) $out[] = $r['nama'];
            if (count($out) >= 5) break;
        }
        return response()->json($out);
    }

    protected function grouped(string $sparql): array
    {
        $out = [];
        foreach ($this->fuseki->select($sparql) as $r) {
            $out[$r['id']] = array_filter(explode('|', $r['v'] ?? ''));
        }
        return $out;
    }
}