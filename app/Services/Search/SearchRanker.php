<?php

namespace App\Services\Search;

/**
 * Menghitung skor peringkat gabungan yang dapat dikonfigurasi melalui config/search.php.
 */
class SearchRanker
{
    public function __construct(
        private readonly QueryNormalizer $normalizer,
    ) {
    }

    /**
     * @param array<int, array<string, mixed>> $hotels
     * @param array<string, mixed> $resolved
     * @return array<int, array<string, mixed>>
     */
    public function rank(array $hotels, array $resolved, string $query, bool $includeExplain = false): array
    {
        $weights = (array) config('search.weights', [
            'exact' => 3.0,
            'prefix' => 2.0,
            'fuzzy' => 1.2,
            'entity_match' => 2.0,
            'rating_normal' => 0.5,
            'distance_inverse' => 1.0,
        ]);

        $normQuery = $this->normalizer->normalize($query)['normalized'];

        foreach ($hotels as &$hotel) {
            $scored = $this->scoreHotel($hotel, $resolved, $normQuery, $weights);
            $hotel['rank_score'] = $scored['total'];
            if ($includeExplain) {
                $hotel['rank_explain'] = $scored['breakdown'];
            }
        }
        unset($hotel);

        usort($hotels, static function (array $a, array $b): int {
            $cmp = ($b['rank_score'] ?? 0.0) <=> ($a['rank_score'] ?? 0.0);
            if ($cmp !== 0) {
                return $cmp;
            }
            $da = $a['landmark_distance_km'] ?? $a['jarak_km'] ?? INF;
            $db = $b['landmark_distance_km'] ?? $b['jarak_km'] ?? INF;
            return $da <=> $db;
        });

        return $hotels;
    }

    /**
     * @param array<string, mixed> $hotel
     * @param array<string, mixed> $resolved
     * @param array<string, float> $weights
     * @return array{total: float, breakdown: array<string, float>}
     */
    public function scoreHotel(array $hotel, array $resolved, string $normQuery, array $weights): array
    {
        $normName = $this->normalizer->normalize((string) ($hotel['nama'] ?? ''))['normalized'];

        $exact = ($normQuery !== '' && $normName === $normQuery) ? 1.0 : 0.0;
        $prefix = ($exact === 0.0 && $normQuery !== '' && str_starts_with($normName, $normQuery)) ? 1.0 : 0.0;

        $fuzzy = 0.0;
        foreach ((array) ($resolved['hotels'] ?? []) as $hEnt) {
            if (($hEnt['id'] ?? '') === ($hotel['id'] ?? '')) {
                $fuzzy = max($fuzzy, (float) ($hEnt['score'] ?? 0.0));
            }
        }
        if ($fuzzy === 0.0 && $normQuery !== '' && str_contains($normName, $normQuery)) {
            $fuzzy = 0.7;
        }

        // Hitung proporsi entitas (fasilitas, landmark, jalan) yang cocok
        $entityTotal = 0;
        $entityHits = 0;
        if (! empty($resolved['landmark'])) {
            $entityTotal++;
            $lmLabel = mb_strtolower((string) ($resolved['landmark']['label'] ?? ''), 'UTF-8');
            $hotelLms = array_map(fn ($x) => mb_strtolower((string) $x, 'UTF-8'), (array) ($hotel['landmarks'] ?? []));
            if (in_array($lmLabel, $hotelLms, true) || ($hotel['landmark_distance_km'] ?? null) !== null) {
                $entityHits++;
            }
        }
        $hotelFacs = mb_strtolower(implode(' ', (array) ($hotel['fasilitas'] ?? [])), 'UTF-8');
        foreach ((array) ($resolved['facilities'] ?? []) as $facEnt) {
            $entityTotal++;
            $facLabel = mb_strtolower((string) ($facEnt['label'] ?? ''), 'UTF-8');
            if ($facLabel !== '' && str_contains($hotelFacs, $facLabel)) {
                $entityHits++;
            }
        }
        foreach ((array) ($resolved['streets'] ?? []) as $stEnt) {
            $entityTotal++;
            $stLabel = mb_strtolower((string) ($stEnt['label'] ?? ''), 'UTF-8');
            $addr = mb_strtolower((string) ($hotel['alamat'] ?? ''), 'UTF-8');
            $stBare = preg_replace('/^jalan\s+/u', '', $stLabel) ?? $stLabel;
            if ($stBare !== '' && str_contains($addr, $stBare)) {
                $entityHits++;
            }
        }
        $entityMatch = $entityTotal > 0 ? ($entityHits / $entityTotal) : 0.0;

        $ratingRaw = (float) ($hotel['db_rating'] ?? $hotel['rating'] ?? 0.0);
        $ratingNormal = max(0.0, min(1.0, $ratingRaw / 5.0));

        $distKm = $hotel['landmark_distance_km'] ?? $hotel['jarak_km'] ?? null;
        $distanceInverse = ($distKm !== null) ? (1.0 / (1.0 + max(0.0, (float) $distKm))) : 0.0;

        $wExact = (float) ($weights['exact'] ?? 3.0);
        $wPrefix = (float) ($weights['prefix'] ?? 2.0);
        $wFuzzy = (float) ($weights['fuzzy'] ?? 1.2);
        $wEntity = (float) ($weights['entity_match'] ?? 2.0);
        $wRating = (float) ($weights['rating_normal'] ?? 0.5);
        $wDist = (float) ($weights['distance_inverse'] ?? 1.0);

        $total = round(
            ($exact * $wExact)
            + ($prefix * $wPrefix)
            + ($fuzzy * $wFuzzy)
            + ($entityMatch * $wEntity)
            + ($ratingNormal * $wRating)
            + ($distanceInverse * $wDist),
            4
        );

        return [
            'total' => $total,
            'breakdown' => [
                'exact' => round($exact * $wExact, 4),
                'prefix' => round($prefix * $wPrefix, 4),
                'fuzzy' => round($fuzzy * $wFuzzy, 4),
                'entity_match' => round($entityMatch * $wEntity, 4),
                'rating_normal' => round($ratingNormal * $wRating, 4),
                'distance_inverse' => round($distanceInverse * $wDist, 4),
                'total' => $total,
            ],
        ];
    }
}
