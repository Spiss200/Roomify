<?php

namespace App\Services\Search;

use App\Services\FusekiClient;
use Illuminate\Support\Facades\Cache;

/**
 * Kamus entitas pencarian (hotel, landmark, fasilitas, kota/kecamatan, jalan)
 * yang dibangun dari Fuseki (dengan fallback JSON) dan disimpan dalam cache berversi.
 */
class Lexicon
{
    public const VERSION_KEY = 'search_lexicon_version';
    private const CACHE_PREFIX = 'search_lexicon_payload_v';

    public function __construct(
        private readonly FusekiClient $fuseki,
        private readonly QueryNormalizer $normalizer,
    ) {
    }

    public function cacheVersion(): int
    {
        return max(1, (int) Cache::get(self::VERSION_KEY, 1));
    }

    public function cacheKey(): string
    {
        return self::CACHE_PREFIX . $this->cacheVersion();
    }

    /**
     * Ambil seluruh entri kamus dari cache atau bangun ulang jika belum tersedia.
     *
     * @return array<int, array{type: string, id: string, label: string, sublabel: string, aliases: array<int, string>, tokens: array<int, string>, meta?: array<string, mixed>}>
     */
    public function entries(): array
    {
        $payload = $this->payload();

        return $payload['entries'] ?? [];
    }

    /**
     * Ambil entri kamus terfilter berdasarkan tipe (hotel, landmark, facility, city, street).
     *
     * @return array<int, array{type: string, id: string, label: string, sublabel: string, aliases: array<int, string>, tokens: array<int, string>, meta?: array<string, mixed>}>
     */
    public function byType(string $type): array
    {
        return array_values(array_filter(
            $this->entries(),
            fn(array $entry): bool => ($entry['type'] ?? '') === $type
        ));
    }

    /**
     * Statistik ukuran kamus dan waktu bangun terakhir.
     *
     * @return array{total: int, by_type: array<string, int>, build_time_ms: float, version: int, source: string}
     */
    public function stats(): array
    {
        $payload = $this->payload();

        return $payload['stats'];
    }

    /**
     * Bangun ulang kamus secara eksplisit dan simpan di cache versi aktif.
     *
     * @return array{entries: array<int, array<string, mixed>>, stats: array<string, mixed>}
     */
    public function build(): array
    {
        $payload = $this->compilePayload();
        $ttl = max(60, (int) config('search.lexicon_ttl', 3600));
        Cache::put($this->cacheKey(), $payload, $ttl);

        return $payload;
    }

    /**
     * Invalidate kamus dengan menaikkan nomor versi cache.
     */
    public function flush(): int
    {
        $oldKey = $this->cacheKey();
        $nextVersion = $this->cacheVersion() + 1;
        Cache::forget($oldKey);
        Cache::forever(self::VERSION_KEY, $nextVersion);

        return $nextVersion;
    }

    /**
     * @return array{entries: array<int, array<string, mixed>>, stats: array<string, mixed>}
     */
    private function payload(): array
    {
        $ttl = max(60, (int) config('search.lexicon_ttl', 3600));

        return Cache::remember($this->cacheKey(), $ttl, fn(): array => $this->compilePayload());
    }

    /**
     * Susun entri kamus dari data Fuseki + fallback JSON + konfigurasi alias/sinonim.
     *
     * @return array{entries: array<int, array<string, mixed>>, stats: array<string, mixed>}
     */
    private function compilePayload(): array
    {
        $start = hrtime(true);
        $maxPerType = max(50, (int) config('search.lexicon_max_per_type', 500));
        $source = 'fuseki';

        $hotels = $this->fetchHotels($source);
        $landmarks = $this->fetchLandmarks();
        $facilities = $this->fetchFacilities();
        $cities = $this->fetchCities();

        $entries = [];

        // 1. Hotel
        $hotelCount = 0;
        foreach ($hotels as $h) {
            if ($hotelCount >= $maxPerType) {
                break;
            }
            $label = trim((string) ($h['label'] ?? ''));
            $id = trim((string) ($h['id'] ?? ''));
            if ($label === '' || $id === '') {
                continue;
            }
            $aliases = [$label];
            $withoutMedan = trim((string) preg_replace('/\s*-?\s*medan$/iu', '', $label));
            if ($withoutMedan !== '' && mb_strtolower($withoutMedan) !== mb_strtolower($label)) {
                $aliases[] = $withoutMedan;
            }

            $entries[] = $this->makeEntry(
                type: 'hotel',
                id: $id,
                label: $label,
                sublabel: trim((string) ($h['address'] ?? 'Hotel di Medan')),
                aliases: $aliases,
                meta: [
                    'address' => $h['address'] ?? '',
                    'rating' => $h['rating'] ?? null,
                ]
            );
            $hotelCount++;
        }

        // 2. Landmark + alias + extra landmarks (seperti USU)
        $aliasConfig = config('search.landmark_aliases', []);
        $seenLandmarks = [];
        $lmCount = 0;
        foreach ($landmarks as $lm) {
            if ($lmCount >= $maxPerType) {
                break;
            }
            $id = trim((string) ($lm['id'] ?? ''));
            $label = trim((string) ($lm['label'] ?? ''));
            if ($id === '' || $label === '' || isset($seenLandmarks[$id])) {
                continue;
            }
            $seenLandmarks[$id] = true;
            $aliases = array_merge([$label], (array) ($aliasConfig[$id] ?? []));
            $entries[] = $this->makeEntry(
                type: 'landmark',
                id: $id,
                label: $label,
                sublabel: trim((string) ($lm['category'] ?? 'Landmark')),
                aliases: $aliases,
                meta: [
                    'lat' => $lm['lat'] ?? null,
                    'lon' => $lm['lon'] ?? null,
                    'address' => $lm['address'] ?? '',
                    'rdf' => (bool) ($lm['rdf'] ?? true),
                ]
            );
            $lmCount++;
        }

        foreach ((array) config('search.extra_landmarks', []) as $extra) {
            if ($lmCount >= $maxPerType) {
                break;
            }
            $id = trim((string) ($extra['id'] ?? ''));
            $label = trim((string) ($extra['name'] ?? ''));
            if ($id === '' || $label === '' || isset($seenLandmarks[$id])) {
                continue;
            }
            $seenLandmarks[$id] = true;
            $aliases = array_merge([$label], (array) ($extra['aliases'] ?? []));
            $entries[] = $this->makeEntry(
                type: 'landmark',
                id: $id,
                label: $label,
                sublabel: trim((string) ($extra['category'] ?? 'Landmark')),
                aliases: $aliases,
                meta: [
                    'lat' => $extra['lat'] ?? null,
                    'lon' => $extra['lon'] ?? null,
                    'address' => $extra['address'] ?? '',
                    'rdf' => false,
                ]
            );
            $lmCount++;
        }

        // 3. Fasilitas + sinonim minimal
        $synonymsConfig = (array) config('search.synonyms', []);
        $seenFac = [];
        $facCount = 0;
        foreach ($facilities as $fac) {
            if ($facCount >= $maxPerType) {
                break;
            }
            $id = trim((string) ($fac['id'] ?? ''));
            $label = trim((string) ($fac['label'] ?? ''));
            if ($id === '' || $label === '' || isset($seenFac[$id])) {
                continue;
            }
            $seenFac[$id] = true;
            $aliases = array_merge([$label], (array) ($synonymsConfig[$id] ?? []));
            $entries[] = $this->makeEntry(
                type: 'facility',
                id: $id,
                label: $label,
                sublabel: 'Fasilitas Hotel',
                aliases: $aliases
            );
            $facCount++;
        }

        foreach ($synonymsConfig as $id => $syns) {
            if ($facCount >= $maxPerType || isset($seenFac[$id])) {
                continue;
            }
            $seenFac[$id] = true;
            $label = ucwords(str_replace(['fac-', '-'], ['', ' '], (string) $id));
            $aliases = array_merge([$label], (array) $syns);
            $entries[] = $this->makeEntry(
                type: 'facility',
                id: (string) $id,
                label: $label,
                sublabel: 'Fasilitas Hotel',
                aliases: $aliases
            );
            $facCount++;
        }

        // 4. Ekstraksi jalan & kecamatan/kota dari alamat hotel + landmark
        [$streets, $districts] = $this->extractAddressEntities($hotels, $landmarks, $cities, $maxPerType);

        foreach ($districts as $city) {
            $entries[] = $this->makeEntry(
                type: 'city',
                id: $city['id'],
                label: $city['label'],
                sublabel: 'Kota / Area Medan',
                aliases: $city['aliases']
            );
        }

        foreach ($streets as $street) {
            $entries[] = $this->makeEntry(
                type: 'street',
                id: $street['id'],
                label: $street['label'],
                sublabel: $street['sublabel'],
                aliases: $street['aliases']
            );
        }

        $byType = [];
        foreach ($entries as $entry) {
            $t = $entry['type'];
            $byType[$t] = ($byType[$t] ?? 0) + 1;
        }

        $elapsedMs = round((hrtime(true) - $start) / 1e6, 2);

        return [
            'entries' => $entries,
            'stats' => [
                'total' => count($entries),
                'by_type' => $byType,
                'build_time_ms' => $elapsedMs,
                'version' => $this->cacheVersion(),
                'source' => $source,
            ],
        ];
    }

    /**
     * @return array<int, array{id: string, label: string, address: string, rating: ?float}>
     */
    private function fetchHotels(string &$source): array
    {
        $sparql = <<<'SPARQL'
PREFIX roomify: <https://roomify.example/ontology#>
SELECT ?h ?nama ?alamat ?rating WHERE {
  ?h a roomify:Hotel ;
     roomify:name ?nama .
  OPTIONAL { ?h roomify:address ?alamat }
  OPTIONAL { ?h roomify:rating ?rating }
}
LIMIT 500
SPARQL;

        $rows = $this->fuseki->select($sparql);
        if ($this->fuseki->isFallbackActive() || empty($rows)) {
            $source = 'fallback';
            $jsonPath = base_path('semantic/scrape/hotels_complete.json');
            if (is_file($jsonPath)) {
                $decoded = json_decode((string) file_get_contents($jsonPath), true);
                if (is_array($decoded)) {
                    $out = [];
                    foreach ($decoded as $item) {
                        $id = trim((string) ($item['id'] ?? ''));
                        $name = trim((string) ($item['name'] ?? ''));
                        if ($id === '' || $name === '') {
                            continue;
                        }
                        $out[] = [
                            'id' => $id,
                            'label' => $name,
                            'address' => trim((string) ($item['address'] ?? '')),
                            'rating' => isset($item['rating']) ? (float) $item['rating'] : null,
                        ];
                    }

                    return $out;
                }
            }
        }

        $out = [];
        $seen = [];
        foreach ($rows as $row) {
            $uri = (string) ($row['h'] ?? '');
            $id = str_contains($uri, '#') ? substr($uri, strrpos($uri, '#') + 1) : $uri;
            $label = trim((string) ($row['nama'] ?? ''));
            if ($id === '' || $label === '' || isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            $out[] = [
                'id' => $id,
                'label' => $label,
                'address' => trim((string) ($row['alamat'] ?? '')),
                'rating' => isset($row['rating']) ? (float) $row['rating'] : null,
            ];
        }

        return $out;
    }

    /**
     * @return array<int, array{id: string, label: string, category: string, address: string, lat: ?float, lon: ?float, rdf: bool}>
     */
    private function fetchLandmarks(): array
    {
        $sparql = <<<'SPARQL'
PREFIX roomify: <https://roomify.example/ontology#>
SELECT ?lm ?nama ?kat ?alamat ?lat ?lon WHERE {
  ?lm a roomify:Landmark ;
      roomify:name ?nama .
  OPTIONAL { ?lm roomify:category ?kat }
  OPTIONAL { ?lm roomify:address ?alamat }
  OPTIONAL { ?lm roomify:latitude ?lat }
  OPTIONAL { ?lm roomify:longitude ?lon }
}
LIMIT 100
SPARQL;

        $rows = $this->fuseki->select($sparql);
        $out = [];
        $seen = [];

        foreach ($rows as $row) {
            $uri = (string) ($row['lm'] ?? '');
            $id = str_contains($uri, '#') ? substr($uri, strrpos($uri, '#') + 1) : $uri;
            $label = trim((string) ($row['nama'] ?? ''));
            if ($id === '' || $label === '' || isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            $out[] = [
                'id' => $id,
                'label' => $label,
                'category' => trim((string) ($row['kat'] ?? 'Landmark')),
                'address' => trim((string) ($row['alamat'] ?? '')),
                'lat' => isset($row['lat']) ? (float) $row['lat'] : null,
                'lon' => isset($row['lon']) ? (float) $row['lon'] : null,
                'rdf' => true,
            ];
        }

        // Lengkapi dari konstanta LANDMARKS jika ada yang tidak terbaca
        foreach (FusekiClient::LANDMARKS as $lm) {
            $id = (string) ($lm['id'] ?? '');
            if ($id === '' || isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            $out[] = [
                'id' => $id,
                'label' => (string) ($lm['name'] ?? ''),
                'category' => (string) ($lm['category'] ?? 'Landmark'),
                'address' => (string) ($lm['address'] ?? ''),
                'lat' => isset($lm['lat']) ? (float) $lm['lat'] : null,
                'lon' => isset($lm['lon']) ? (float) $lm['lon'] : null,
                'rdf' => true,
            ];
        }

        return $out;
    }

    /**
     * @return array<int, array{id: string, label: string}>
     */
    private function fetchFacilities(): array
    {
        $sparql = <<<'SPARQL'
PREFIX roomify: <https://roomify.example/ontology#>
SELECT DISTINCT ?f ?nama WHERE {
  ?f a roomify:Facility ;
     roomify:name ?nama .
}
LIMIT 100
SPARQL;

        $rows = $this->fuseki->select($sparql);
        $out = [];
        foreach ($rows as $row) {
            $uri = (string) ($row['f'] ?? '');
            $id = str_contains($uri, '#') ? substr($uri, strrpos($uri, '#') + 1) : $uri;
            $label = trim((string) ($row['nama'] ?? ''));
            if ($id !== '' && $label !== '') {
                $out[] = ['id' => $id, 'label' => $label];
            }
        }

        if (!empty($out)) {
            return $out;
        }

        // Fallback dari hotels_complete.json
        $jsonPath = base_path('semantic/scrape/hotels_complete.json');
        if (!is_file($jsonPath)) {
            return [];
        }
        $decoded = json_decode((string) file_get_contents($jsonPath), true);
        if (!is_array($decoded)) {
            return [];
        }

        $seen = [];
        foreach ($decoded as $item) {
            foreach ((array) ($item['facilities'] ?? []) as $facName) {
                $label = trim((string) $facName);
                if ($label === '') {
                    continue;
                }
                $slug = 'fac-' . preg_replace('/[^a-z0-9]+/', '-', mb_strtolower($label, 'UTF-8'));
                $slug = trim($slug, '-');
                if (!isset($seen[$slug])) {
                    $seen[$slug] = ['id' => $slug, 'label' => $label];
                }
            }
        }

        return array_values($seen);
    }

    /**
     * @return array<int, array{id: string, label: string}>
     */
    private function fetchCities(): array
    {
        $sparql = <<<'SPARQL'
PREFIX roomify: <https://roomify.example/ontology#>
SELECT DISTINCT ?c ?nama WHERE {
  ?c a roomify:City ;
     roomify:name ?nama .
}
LIMIT 50
SPARQL;

        $rows = $this->fuseki->select($sparql);
        $out = [];
        foreach ($rows as $row) {
            $uri = (string) ($row['c'] ?? '');
            $id = str_contains($uri, '#') ? substr($uri, strrpos($uri, '#') + 1) : $uri;
            $label = trim((string) ($row['nama'] ?? ''));
            if ($id !== '' && $label !== '') {
                $out[] = ['id' => $id, 'label' => $label];
            }
        }

        if (empty($out)) {
            $out[] = ['id' => 'city-medan', 'label' => 'Medan'];
        }

        return $out;
    }

    /**
     * Ekstrak nama jalan dan kecamatan/kelurahan dari alamat hotel dan landmark.
     *
     * @param array<int, array<string, mixed>> $hotels
     * @param array<int, array<string, mixed>> $landmarks
     * @param array<int, array<string, mixed>> $cities
     * @return array{0: array<int, array<string, mixed>>, 1: array<int, array<string, mixed>>}
     */
    private function extractAddressEntities(array $hotels, array $landmarks, array $cities, int $maxPerType): array
    {
        $streets = [];
        $districts = [];

        foreach ($cities as $c) {
            $key = mb_strtolower((string) $c['label'], 'UTF-8');
            $districts[$key] = [
                'id' => (string) $c['id'],
                'label' => (string) $c['label'],
                'aliases' => [(string) $c['label']],
            ];
        }

        $addresses = [];
        foreach ($hotels as $h) {
            if (!empty($h['address'])) {
                $addresses[] = (string) $h['address'];
            }
        }
        foreach ($landmarks as $lm) {
            if (!empty($lm['address'])) {
                $addresses[] = (string) $lm['address'];
            }
        }

        foreach ($addresses as $addr) {
            $parts = array_values(array_filter(array_map('trim', explode(',', $addr)), fn($p) => $p !== ''));
            if (empty($parts)) {
                continue;
            }

            $first = $parts[0];
            if (preg_match('/^(Jalan|Jl\.?|Jln\.?|Gang|Gg\.?)\s+/iu', $first)) {
                $cleanStreet = trim((string) preg_replace('/\s+No\.?\s*[A-Za-z0-9\/-]+.*$/iu', '', $first));
                if ($cleanStreet !== '' && count($streets) < $maxPerType) {
                    $norm = $this->normalizer->normalize($cleanStreet);
                    $key = $norm['normalized'];
                    if ($key !== '' && !isset($streets[$key])) {
                        $shortStreet = trim((string) preg_replace('/^(jalan|gang)\s+/u', '', $key));
                        $aliases = [$cleanStreet, $key];
                        if ($shortStreet !== '' && mb_strlen($shortStreet) >= 4) {
                            $aliases[] = $shortStreet;
                        }
                        $areaHint = count($parts) > 1 ? implode(', ', array_slice($parts, 1)) : 'Medan';
                        $streets[$key] = [
                            'id' => 'street-' . substr(md5($key), 0, 10),
                            'label' => ucwords($key),
                            'sublabel' => 'Jalan · ' . $areaHint,
                            'aliases' => array_values(array_unique($aliases)),
                        ];
                    }
                }
            }

            foreach (array_slice($parts, 1) as $segment) {
                if (count($districts) >= $maxPerType) {
                    break;
                }
                $cleanDist = trim((string) preg_replace('/\s+No\.?\s*[A-Za-z0-9\/-]+.*$/iu', '', $segment));
                if ($cleanDist === '' || preg_match('/^(Jalan|Jl\.?|Gang|Gg\.?)/iu', $cleanDist) || is_numeric($cleanDist)) {
                    continue;
                }
                $norm = $this->normalizer->normalize($cleanDist);
                $key = $norm['normalized'];
                if ($key === '' || mb_strlen($key) < 3) {
                    continue;
                }
                if (!isset($districts[$key])) {
                    $districts[$key] = [
                        'id' => 'area-' . substr(md5($key), 0, 10),
                        'label' => $cleanDist,
                        'aliases' => [$cleanDist, $key],
                    ];
                }
            }
        }

        // Pastikan kombinasi populer seperti Jalan Merdeka tersedia bila wilayah Merdeka eksis
        if (isset($districts['merdeka']) && !isset($streets['jalan merdeka']) && count($streets) < $maxPerType) {
            $streets['jalan merdeka'] = [
                'id' => 'street-' . substr(md5('jalan merdeka'), 0, 10),
                'label' => 'Jalan Merdeka',
                'sublabel' => 'Jalan · Area Merdeka, Medan',
                'aliases' => ['Jalan Merdeka', 'jalan merdeka', 'jl. merdeka', 'merdeka'],
            ];
        }

        return [array_values($streets), array_values($districts)];
    }

    /**
     * @param array<int, string> $aliases
     * @param array<string, mixed> $meta
     * @return array<string, mixed>
     */
    private function makeEntry(
        string $type,
        string $id,
        string $label,
        string $sublabel,
        array $aliases,
        array $meta = []
    ): array {
        $normLabel = $this->normalizer->normalize($label);
        $cleanAliases = [];
        $tokenSet = [];

        foreach ($normLabel['tokens'] as $t) {
            $tokenSet[$t] = true;
        }

        foreach ($aliases as $alias) {
            $normAlias = $this->normalizer->normalize((string) $alias);
            if ($normAlias['normalized'] !== '') {
                $cleanAliases[$normAlias['normalized']] = true;
            }
            foreach ($normAlias['tokens'] as $t) {
                $tokenSet[$t] = true;
            }
        }

        return [
            'type' => $type,
            'id' => $id,
            'label' => $label,
            'sublabel' => $sublabel,
            'aliases' => array_keys($cleanAliases),
            'tokens' => array_keys($tokenSet),
            'meta' => $meta,
        ];
    }
}
