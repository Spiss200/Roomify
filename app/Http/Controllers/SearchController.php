<?php

namespace App\Http\Controllers;

use App\Services\FusekiClient;
use App\Services\Search\EntityResolver;
use App\Services\Search\FuzzyMatcher;
use App\Services\Search\SearchRanker;
use App\Services\SparqlBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class SearchController extends Controller
{
    const SYNONYMS = [
        'kolam' => 'fac-kolam-renang', 'pool' => 'fac-kolam-renang',
        'sarapan' => 'fac-sarapan', 'breakfast' => 'fac-sarapan',
        'gym' => 'fac-gym', 'fitness' => 'fac-gym',
        'parkir' => 'fac-parkir', 'wifi' => 'fac-wifi',
    ];

    public function __construct(protected FusekiClient $fuseki) {}

    public function index(Request $request)
    {
        $maxLen = max(20, (int) config('search.max_query_length', 120));
        $rawInput = (string) $request->input('q', '');
        $rawInput = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $rawInput) ?? '';
        $q = mb_substr(trim($rawInput), 0, $maxLen, 'UTF-8');
        $query = $q;
        $sort = (string) $request->input('sort', 'relevansi');
        $rawMode = $request->boolean('raw');

        $b = new SparqlBuilder();
        $b->sort($sort);

        /** @var EntityResolver $resolver */
        $resolver = app(EntityResolver::class);
        $resolved = $resolver->resolve($q, ! $rawMode);

        $detectedLandmark = null;
        $extraLandmarkInfo = null;
        $selectedLandmark = (string) $request->input('landmark', '');

        if ($selectedLandmark === '' && ! $rawMode && ! empty($resolved['landmark'])) {
            $lmEntity = $resolved['landmark'];
            $detectedLandmark = $lmEntity;
            $selectedLandmark = (string) ($lmEntity['label'] ?? '');

            $extraLandmarks = (array) config('search.extra_landmarks', []);
            foreach ($extraLandmarks as $ex) {
                if (($ex['id'] ?? '') === ($lmEntity['id'] ?? '')) {
                    $extraLandmarkInfo = [
                        'id' => $ex['id'],
                        'name' => $ex['name'],
                        'lat' => $ex['lat'],
                        'lon' => $ex['lon'],
                    ];
                    break;
                }
            }

            if ($extraLandmarkInfo === null && $selectedLandmark !== '') {
                $request->merge(['landmark' => $selectedLandmark]);
            }
        }

        // Gabungkan fasilitas dari EntityResolver (jika bukan mode teks biasa) + filter manual
        $facilitySlugs = [];
        if (! $rawMode) {
            foreach ((array) ($resolved['facilities'] ?? []) as $facEntity) {
                $id = (string) ($facEntity['id'] ?? '');
                if ($id !== '') {
                    $facilitySlugs[] = str_starts_with($id, 'fac-') ? $id : 'fac-' . Str::slug($id);
                }
            }
        }
        foreach ((array) $request->input('facilities', []) as $f) {
            $slug = (string) $f;
            if ($slug !== '') {
                $facilitySlugs[] = str_starts_with($slug, 'fac-') ? $slug : 'fac-' . Str::slug($slug);
            }
        }
        foreach (array_values(array_unique($facilitySlugs)) as $facSlug) {
            $b->facility($facSlug);
        }

        // Terapkan kata kunci / entitas ke SparqlBuilder
        $maxTokens = max(3, (int) config('search.max_tokens', 12));
        $expandStreetToken = static function (string $tok): string|array {
            return $tok === 'jalan' ? ['jalan', 'jl'] : $tok;
        };

        if ($rawMode) {
            if ($q !== '') {
                $b->keyword($q);
            }
        } elseif (! empty($resolved['hotels'])) {
            $hotelLabel = (string) ($resolved['hotels'][0]['label'] ?? '');
            $hotelTokens = array_slice(preg_split('/\s+/u', mb_strtolower($hotelLabel, 'UTF-8'), -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, $maxTokens);
            if (! empty($hotelTokens)) {
                $b->terms($hotelTokens);
            }
        } elseif (! empty($resolved['streets']) && ($resolved['residual_query'] ?? '') === '') {
            $streetLabel = (string) ($resolved['streets'][0]['label'] ?? '');
            $streetTokens = array_slice(preg_split('/\s+/u', mb_strtolower($streetLabel, 'UTF-8'), -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, $maxTokens);
            if (! empty($streetTokens)) {
                $b->terms(array_map($expandStreetToken, $streetTokens));
            }
        } elseif (($resolved['residual_query'] ?? '') !== '') {
            $resTokens = array_slice(preg_split('/\s+/u', (string) $resolved['residual_query'], -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, $maxTokens);
            if (! empty($resTokens)) {
                $b->terms(array_map($expandStreetToken, $resTokens));
            }
        } elseif (empty($resolved['entities']) && ($resolved['normalized'] ?? '') !== '') {
            $normTokens = array_slice(preg_split('/\s+/u', (string) $resolved['normalized'], -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, $maxTokens);
            if (! empty($normTokens)) {
                $b->terms(array_map($expandStreetToken, $normTokens));
            }
        }

        if ($request->filled('max_price'))  $b->maxPrice((int) $request->input('max_price'));
        if ($request->filled('price_max')) $b->maxPrice((int) $request->input('price_max'));
        if ($request->filled('price_min')) $b->minPrice((int) $request->input('price_min'));
        if ($request->filled('min_rating')) $b->minRating((float) $request->input('min_rating'));
        if ($request->filled('star'))       $b->minStar((int) $request->input('star'));
        if ($request->filled('rating'))     $b->minStar((int) $request->input('rating'));
        if ($selectedLandmark !== '' && $extraLandmarkInfo === null) {
            $b->landmark($selectedLandmark);
        }
        if ($request->boolean('with_price') || $request->input('has_price') === '1') {
            $b->onlyWithPrice();
        }

        $cacheTtl = max(0, (int) config('search.popular_cache_ttl', 60));
        $sparqlQuery = $b->build(400);
        $cacheKey = 'search:query:v1:' . md5($sparqlQuery);

        // Retrieve up to 400 hotels (cached 60s untuk kueri populer)
        $rows = $cacheTtl > 0
            ? Cache::remember($cacheKey, $cacheTtl, fn () => $this->fuseki->select($sparqlQuery))
            : $this->fuseki->select($sparqlQuery);

        $p = 'PREFIX roomify: <https://roomify.example/ontology#>';
        $fac = $cacheTtl > 0
            ? Cache::remember('search:fac_map:v1', $cacheTtl, fn () => $this->grouped("$p SELECT ?id (GROUP_CONCAT(DISTINCT ?n; separator='|') AS ?v) WHERE {
                ?h roomify:hasFacility ?f . ?f roomify:name ?n .
                BIND(STRAFTER(STR(?h), '#') AS ?id) } GROUP BY ?id"))
            : $this->grouped("$p SELECT ?id (GROUP_CONCAT(DISTINCT ?n; separator='|') AS ?v) WHERE {
                ?h roomify:hasFacility ?f . ?f roomify:name ?n .
                BIND(STRAFTER(STR(?h), '#') AS ?id) } GROUP BY ?id");

        $lm = $cacheTtl > 0
            ? Cache::remember('search:lm_map:v1', $cacheTtl, fn () => $this->grouped("$p SELECT ?id (GROUP_CONCAT(DISTINCT ?n; separator='|') AS ?v) WHERE {
                ?h roomify:nearLandmark ?l . ?l roomify:name ?n .
                BIND(STRAFTER(STR(?h), '#') AS ?id) } GROUP BY ?id"))
            : $this->grouped("$p SELECT ?id (GROUP_CONCAT(DISTINCT ?n; separator='|') AS ?v) WHERE {
                ?h roomify:nearLandmark ?l . ?l roomify:name ?n .
                BIND(STRAFTER(STR(?h), '#') AS ?id) } GROUP BY ?id");

        // Retrieve all 24 landmarks via SPARQL
        $landmarksQuery = "$p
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
            } ORDER BY DESC(?ulasan)";
        $landmarks = $cacheTtl > 0
            ? Cache::remember('search:landmarks_list:v1', $cacheTtl, fn () => $this->fuseki->select($landmarksQuery))
            : $this->fuseki->select($landmarksQuery);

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

        $landmarkInfo = $extraLandmarkInfo;
        if ($landmarkInfo === null && $selectedLandmark !== '') {
            foreach (FusekiClient::LANDMARKS as $lmItem) {
                if (str_contains(strtolower($lmItem['name']), strtolower($selectedLandmark)) || str_contains(strtolower($selectedLandmark), strtolower($lmItem['name']))) {
                    $landmarkInfo = $lmItem;
                    break;
                }
            }
        }

        if ($landmarkInfo !== null && isset($landmarkInfo['lat'], $landmarkInfo['lon'])) {
            $lmLat = (float) $landmarkInfo['lat'];
            $lmLon = (float) $landmarkInfo['lon'];
            foreach ($hotels as &$h) {
                if (! empty($h['latitude']) && ! empty($h['longitude'])) {
                    $d = $this->haversineKm($lmLat, $lmLon, (float) $h['latitude'], (float) $h['longitude']);
                    $h['landmark_distance_km'] = $d;
                    if ($h['jarak_km'] === null) {
                        $h['jarak_km'] = $d;
                        $h['jarak'] = $d < 1
                            ? round($d * 1000) . ' m'
                            : number_format($d, 1, ',', '.') . ' km';
                    }
                } else {
                    $h['landmark_distance_km'] = null;
                }
            }
            unset($h);
        }

        $explainMode = app()->environment('local', 'testing') && $request->boolean('explain');

        // Algoritma Rekomendasi Pintar Roomify:
        if (! empty($hotels) && ($q !== '' || $landmarkInfo !== null || ! empty($facilitySlugs) || $explainMode)) {
            /** @var SearchRanker $ranker */
            $ranker = app(SearchRanker::class);
            if ($sort === 'relevansi' || empty($request->input('sort'))) {
                $hotels = $ranker->rank($hotels, $resolved, $q, $explainMode);
                if ($extraLandmarkInfo !== null && count($hotels) > 40) {
                    $hotels = array_slice($hotels, 0, 40);
                }
            } elseif ($explainMode) {
                $ranked = $ranker->rank($hotels, $resolved, $q, true);
                $explainById = [];
                foreach ($ranked as $rh) {
                    $explainById[$rh['id']] = $rh['rank_explain'] ?? null;
                }
                foreach ($hotels as &$h) {
                    $h['rank_explain'] = $explainById[$h['id']] ?? null;
                }
                unset($h);
            }
        } elseif ($userLat && $userLng && ($sort === 'terdekat' || $sort === 'relevansi' || empty($request->input('sort')))) {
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
        } elseif (empty($q) && $selectedLandmark === '' && ! $request->filled('star') && ! $request->filled('max_price') && ! $request->filled('price_max') && (! $request->filled('sort') || $sort === 'relevansi')) {
            // Pas tidak ada filter pencarian dan belum ada lokasi GPS: acak (shuffle) agar tampilan segar dan dinamis
            shuffle($hotels);
        }

        $emptySuggestions = [];
        if (empty($hotels) && $q !== '') {
            /** @var FuzzyMatcher $matcher */
            $matcher = app(FuzzyMatcher::class);
            $emptySuggestions = $matcher->match($q, null, 5);
        }

        return view('search.index', compact(
            'hotels',
            'landmarks',
            'q',
            'query',
            'selectedLandmark',
            'landmarkInfo',
            'userLat',
            'userLng',
            'sort',
            'resolved',
            'detectedLandmark',
            'rawMode',
            'emptySuggestions',
            'explainMode'
        ));
    }

    protected function extractTermsAndFilters(string $q): array
    {
        $clean = mb_strtolower(trim($q));
        if ($clean === '') {
            return ['terms' => [], 'facilities' => [], 'landmark' => null];
        }

        $facilities = [];
        $landmark = null;

        // Check for landmark in query
        foreach (FusekiClient::LANDMARKS as $lm) {
            if (str_contains($clean, strtolower($lm['name']))) {
                $landmark = $lm['name'];
                $clean = str_replace(strtolower($lm['name']), '', $clean);
                break;
            }
        }

        $stopWords = [
            'hotel', 'penginapan', 'villa', 'resort', 'homestay', 'kost', 'lodging',
            'yang', 'itu', 'ini', 'di', 'jalan', 'jl', 'jln', 'daerah', 'kawasan',
            'sekitar', 'dekat', 'ada', 'mau', 'cari', 'carikan', 'rekomendasi',
            'mana', 'nih', 'dong', 'ke', 'kota', 'medan', 'pada', 'untuk', 'dengan',
            'bagus', 'murah', 'mewah', 'paling', 'tolong'
        ];

        $tokens = preg_split('/[\s,]+/', $clean, -1, PREG_SPLIT_NO_EMPTY);
        $terms = [];

        foreach ($tokens as $token) {
            $w = trim($token, ".,!?'\"()[]");
            if ($w === '') continue;

            if (isset(self::SYNONYMS[$w])) {
                $facilities[] = self::SYNONYMS[$w];
                continue;
            }

            if (!in_array($w, $stopWords)) {
                $terms[] = $w;
            }
        }

        // Typo correction logic starts here.
        if (!empty($terms)) {
            // Build a dictionary of known hotel and landmark names.
            $hotelRows = $this->fuseki->select(
                'PREFIX roomify: <https://roomify.example/ontology#>
                 SELECT ?nama WHERE { ?h a roomify:Hotel ; roomify:name ?nama }'
            );
            $dictionary = array_map(fn($r) => mb_strtolower($r['nama']), $hotelRows);
            foreach (FusekiClient::LANDMARKS as $lm) {
                $dictionary[] = mb_strtolower($lm['name']);
            }
            $dictionary = array_unique($dictionary);

            $correctedTerms = [];
            foreach ($terms as $term) {
                // Don't correct short terms, as they are likely partial words.
                if (mb_strlen($term) < 4) {
                    $correctedTerms[] = $term;
                    continue;
                }

                $bestMatch = $term; // Default to the original term.
                $shortestDistance = 999; // A high initial value.
                $threshold = mb_strlen($term) > 5 ? 2 : 1;

                foreach ($dictionary as $dictWord) {
                    // If the term is a substring of a dictionary word, it's a valid partial search.
                    if (str_contains($dictWord, $term)) {
                        $bestMatch = $term;
                        $shortestDistance = 0;
                        break; // Exact or partial match found, no need to check further.
                    }

                    $distance = levenshtein($term, $dictWord);
                    if ($distance <= $threshold && $distance < $shortestDistance) {
                        $bestMatch = $dictWord;
                        $shortestDistance = $distance;
                    }
                }
                $correctedTerms[] = $bestMatch;
            }
            $terms = array_unique($correctedTerms);
        }

        return [
            'terms'      => $terms,
            'facilities' => array_unique($facilities),
            'landmark'   => $landmark,
        ];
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

    public function suggest(
        Request $request,
        \App\Services\Search\QueryNormalizer $normalizer,
        \App\Services\Search\FuzzyMatcher $matcher
    ) {
        $raw = (string) $request->query('q', '');
        $maxLen = max(20, (int) config('search.max_query_length', 120));
        $clipped = mb_substr($raw, 0, $maxLen, 'UTF-8');
        $norm = $normalizer->normalize($clipped);
        $needle = $norm['normalized'];

        if (mb_strlen($needle, 'UTF-8') < 3) {
            return response()->json([]);
        }

        $limit = max(1, min(15, (int) config('search.suggest_limit', 8)));
        $matches = $matcher->match($needle, ['hotel', 'landmark', 'facility', 'street'], $limit);

        $out = [];
        foreach ($matches as $m) {
            $corrected = ($m['match_type'] ?? '') === 'fuzzy';
            $defaultSub = match ($m['type']) {
                'landmark' => 'Landmark Medan',
                'facility' => 'Fasilitas Hotel',
                'street'   => 'Jalan / Area Medan',
                default    => 'Hotel di Medan',
            };
            $sublabel = !empty($m['sublabel']) ? (string) $m['sublabel'] : $defaultSub;

            $out[] = [
                'type'         => $m['type'],
                'id'           => $m['id'],
                'label'        => $m['label'],
                'sublabel'     => $sublabel,
                'score'        => round((float) $m['score'], 3),
                'corrected'    => $corrected,
                'did_you_mean' => $corrected ? ('Mungkin maksud Anda: ' . $m['label']) : null,
            ];
        }

        return response()->json(array_slice($out, 0, $limit));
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