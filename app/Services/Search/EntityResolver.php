<?php

namespace App\Services\Search;

/**
 * Mengekstrak niat pencarian (intent) dan entitas terstruktur (landmark, fasilitas,
 * jalan/kota, serta hotel) dari kueri teks bebas berbahasa Indonesia/Inggris.
 */
class EntityResolver
{
    /** Kata pengisi umum yang tidak menjadi nama entitas berdiri sendiri. */
    private const FILLER_TOKENS = [
        'hotel', 'penginapan', 'villa', 'resort', 'homestay', 'kost', 'lodging',
        'yang', 'itu', 'ini', 'di', 'daerah', 'kawasan', 'area', 'wilayah',
        'ada', 'punya', 'dengan', 'berfasilitas', 'fasilitas', 'mau', 'cari',
        'carikan', 'rekomendasi', 'mana', 'ke', 'kota', 'medan', 'pada',
        'untuk', 'bagus', 'murah', 'mewah', 'paling', 'tolong', 'terbaik',
        'termurah', 'hemat', 'terjangkau', 'favorit', 'dan', 'atau',
    ];

    public function __construct(
        private readonly QueryNormalizer $normalizer,
        private readonly FuzzyMatcher $matcher,
    ) {
    }

    /**
     * Resolusi entitas dan niat dari kueri mentah.
     *
     * @return array<string, mixed>
     */
    public function resolve(string $query, bool $enableResolution = true): array
    {
        $norm = $this->normalizer->normalize($query);
        $normalized = $norm['normalized'];
        $tokens = $norm['tokens'];

        if ($normalized === '') {
            return $this->emptyResult($norm);
        }

        $featureEnabled = $enableResolution && (bool) config('search.entity_resolution', true);
        if (! $featureEnabled) {
            return [
                'intent' => 'hotel_search',
                'entities' => [],
                'residual_query' => $normalized,
                'corrected_from' => null,
                'corrected_to' => null,
                'normalized' => $normalized,
                'tokens' => $tokens,
                'trigger_detected' => false,
                'landmark' => null,
                'facilities' => [],
                'streets' => [],
                'cities' => [],
                'hotels' => [],
            ];
        }

        // Deteksi dan lepaskan frasa pemicu ("dekat", "di sekitar", "near", ...)
        $triggerDetected = false;
        $working = $normalized;
        $triggers = (array) config('search.trigger_phrases', []);
        usort($triggers, fn (string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));
        foreach ($triggers as $phrase) {
            $p = mb_strtolower(trim($phrase), 'UTF-8');
            if ($p !== '' && preg_match('/\b' . preg_quote($p, '/') . '\b/u', $working)) {
                $triggerDetected = true;
                $working = preg_replace('/\b' . preg_quote($p, '/') . '\b/u', ' ', $working) ?? $working;
            }
        }
        $working = preg_replace('/\s+/u', ' ', trim($working)) ?? '';
        $workTokens = $working === '' ? [] : explode(' ', $working);

        // Koreksi typo umum kata "hotl" -> "hotel"
        $correctedParts = [];
        foreach ($workTokens as $idx => $tok) {
            if ($tok !== 'hotel' && mb_strlen($tok) >= 4 && $this->matcher->damerauLevenshtein($tok, 'hotel') === 1) {
                $correctedParts[] = $tok . '->hotel';
                $workTokens[$idx] = 'hotel';
            }
        }

        $entities = [];
        $seenEntityKeys = [];
        $consumed = array_fill(0, count($workTokens), false);

        // Pemindaian n-gram serakah (3 -> 2 -> 1 token)
        $maxN = min(3, count($workTokens));
        for ($len = $maxN; $len >= 1; $len--) {
            for ($i = 0; $i <= count($workTokens) - $len; $i++) {
                $alreadyConsumed = false;
                for ($k = $i; $k < $i + $len; $k++) {
                    if ($consumed[$k]) {
                        $alreadyConsumed = true;
                        break;
                    }
                }
                if ($alreadyConsumed) {
                    continue;
                }

                $sliceTokens = array_slice($workTokens, $i, $len);
                if ($len === 1 && in_array($sliceTokens[0], self::FILLER_TOKENS, true)) {
                    continue;
                }
                // Hindari frasa yang seluruhnya filler
                $nonFiller = array_filter($sliceTokens, fn (string $t): bool => ! in_array($t, self::FILLER_TOKENS, true));
                if (empty($nonFiller)) {
                    continue;
                }

                $phrase = implode(' ', $sliceTokens);
                $best = $this->pickBestEntityForSpan($phrase, $len);
                if ($best === null) {
                    continue;
                }

                $entityKey = $best['type'] . ':' . $best['id'];
                if (! isset($seenEntityKeys[$entityKey])) {
                    $seenEntityKeys[$entityKey] = true;
                    $entities[] = [
                        'type' => $best['type'],
                        'id' => $best['id'],
                        'label' => $best['label'],
                        'matched_text' => $phrase,
                        'score' => $best['score'],
                        'match_type' => $best['match_type'],
                        'corrected' => $best['match_type'] === 'fuzzy',
                    ];
                }

                if ($best['match_type'] === 'fuzzy') {
                    $correctedParts[] = $phrase . '->' . $best['label'];
                }

                for ($k = $i; $k < $i + $len; $k++) {
                    $consumed[$k] = true;
                }
            }
        }

        // Kumpulkan sisa token yang bukan entitas dan bukan filler
        $residualTokens = [];
        foreach ($workTokens as $idx => $tok) {
            if ($consumed[$idx]) {
                continue;
            }
            if (in_array($tok, self::FILLER_TOKENS, true)) {
                continue;
            }
            $residualTokens[] = $tok;
        }
        $residualQuery = implode(' ', $residualTokens);

        $landmarks = array_values(array_filter($entities, fn (array $e): bool => $e['type'] === 'landmark'));
        $facilities = array_values(array_filter($entities, fn (array $e): bool => $e['type'] === 'facility'));
        $streets = array_values(array_filter($entities, fn (array $e): bool => $e['type'] === 'street'));
        $cities = array_values(array_filter($entities, fn (array $e): bool => $e['type'] === 'city'));
        $hotels = array_values(array_filter($entities, fn (array $e): bool => $e['type'] === 'hotel'));

        $intent = 'hotel_search';
        if (! empty($landmarks)) {
            $intent = 'landmark_nearby';
        } elseif (! empty($facilities) && empty($hotels) && empty($streets)) {
            $intent = 'facility_search';
        } elseif (! empty($streets) || ! empty($cities)) {
            $intent = 'address_search';
        }

        $correctedFrom = ! empty($correctedParts) ? $norm['original'] : null;
        $correctedTo = null;
        if ($correctedFrom !== null) {
            $labels = array_map(fn (array $e): string => $e['label'], $entities);
            $correctedTo = ! empty($labels) ? implode(' ', $labels) : implode(' ', $workTokens);
        }

        return [
            'intent' => $intent,
            'entities' => $entities,
            'residual_query' => $residualQuery,
            'corrected_from' => $correctedFrom,
            'corrected_to' => $correctedTo,
            'normalized' => $normalized,
            'tokens' => $tokens,
            'trigger_detected' => $triggerDetected,
            'landmark' => $landmarks[0] ?? null,
            'facilities' => $facilities,
            'streets' => $streets,
            'cities' => $cities,
            'hotels' => $hotels,
        ];
    }

    /**
     * Pilih entitas terbaik untuk satu span n-gram dengan prioritas tipe:
     * street (bila awalan 'jalan') > landmark > facility > street > city > hotel.
     *
     * @return array<string, mixed>|null
     */
    private function pickBestEntityForSpan(string $phrase, int $tokenCount): ?array
    {
        $matches = $this->matcher->match($phrase, ['landmark', 'facility', 'street', 'city', 'hotel'], 8);
        if (empty($matches)) {
            return null;
        }

        $startsWithJalan = str_starts_with($phrase, 'jalan ') || str_starts_with($phrase, 'gang ') || str_starts_with($phrase, 'simpang ');
        $charLen = mb_strlen($phrase, 'UTF-8');

        $typePriority = $startsWithJalan
            ? ['street' => 5, 'city' => 4, 'landmark' => 3, 'facility' => 2, 'hotel' => 1]
            : ['landmark' => 5, 'facility' => 4, 'hotel' => 3, 'street' => 2, 'city' => 1];

        $rankOrder = ['exact' => 3, 'prefix' => 2, 'fuzzy' => 1];

        $eligible = [];
        foreach ($matches as $m) {
            $type = $m['type'];
            $mType = $m['match_type'];
            $score = (float) $m['score'];

            // Guard agar kata pendek (< 4 huruf) tidak sembarangan cocok sebagai prefix/fuzzy
            if ($charLen <= 3 && $mType !== 'exact') {
                continue;
            }
            if ($mType === 'fuzzy' && $score < 0.62) {
                continue;
            }
            if ($mType === 'prefix' && $charLen < 4) {
                continue;
            }
            // Untuk span 1 kata yang panjangnya < 5, hindari false positive street/city fuzzy
            if ($tokenCount === 1 && $charLen < 5 && $mType === 'fuzzy' && in_array($type, ['street', 'city'], true)) {
                continue;
            }

            $eligible[] = $m;
        }

        if (empty($eligible)) {
            return null;
        }

        usort($eligible, function (array $a, array $b) use ($rankOrder, $typePriority): int {
            $ra = $rankOrder[$a['match_type']] ?? 0;
            $rb = $rankOrder[$b['match_type']] ?? 0;
            if ($ra !== $rb) {
                return $rb <=> $ra;
            }

            $pa = $typePriority[$a['type']] ?? 0;
            $pb = $typePriority[$b['type']] ?? 0;
            if ($pa !== $pb && abs($a['score'] - $b['score']) < 0.15) {
                return $pb <=> $pa;
            }

            return $b['score'] <=> $a['score'];
        });

        return $eligible[0];
    }

    /**
     * @param array{original: string, normalized: string, tokens: array<int, string>} $norm
     * @return array<string, mixed>
     */
    private function emptyResult(array $norm): array
    {
        return [
            'intent' => 'hotel_search',
            'entities' => [],
            'residual_query' => '',
            'corrected_from' => null,
            'corrected_to' => null,
            'normalized' => $norm['normalized'],
            'tokens' => $norm['tokens'],
            'trigger_detected' => false,
            'landmark' => null,
            'facilities' => [],
            'streets' => [],
            'cities' => [],
            'hotels' => [],
        ];
    }
}
