<?php

namespace App\Services\Search;

use Illuminate\Support\Facades\Cache;

/**
 * Pencocokan fuzzy berbasis Damerau-Levenshtein dan kemiripan trigram
 * dengan ambang adaptif berbasis panjang kata serta cache hasil per kueri.
 */
class FuzzyMatcher
{
    public function __construct(
        private readonly Lexicon $lexicon,
        private readonly QueryNormalizer $normalizer,
    ) {
    }

    /**
     * Cari kandidat entitas kamus berskor untuk sebuah kueri/frasa.
     *
     * @param array<int, string>|null $types Filter tipe entitas (opsional)
     * @return array<int, array<string, mixed>>
     */
    public function match(string $query, ?array $types = null, int $limit = 15): array
    {
        $norm = $this->normalizer->normalize($query);
        $needle = $norm['normalized'];
        if ($needle === '') {
            return [];
        }

        $fuzzyEnabled = (bool) config('search.fuzzy_enabled', true);
        $maxDistConfig = max(0, (int) config('search.max_edit_distance', 2));
        $ttl = max(30, (int) config('search.fuzzy_cache_ttl', 300));
        $lexVersion = $this->lexicon->cacheVersion();

        $typeKey = $types ? implode(',', $types) : 'all';
        $cacheKey = 'search_fuzzy_v' . $lexVersion . '_' . md5($needle . '|' . $typeKey . '|' . $limit . '|' . ($fuzzyEnabled ? '1' : '0') . '|' . $maxDistConfig);

        return Cache::remember($cacheKey, $ttl, function () use ($needle, $types, $limit, $fuzzyEnabled, $maxDistConfig): array {
            $maxPerType = max(1, min(500, (int) config('search.lexicon_max_per_type', 500)));
            $entries = $this->lexicon->entries();

            $countsByType = [];
            $candidates = [];

            foreach ($entries as $entry) {
                $type = (string) ($entry['type'] ?? '');
                if ($types !== null && !in_array($type, $types, true)) {
                    continue;
                }

                $countsByType[$type] = ($countsByType[$type] ?? 0) + 1;
                if ($countsByType[$type] > $maxPerType) {
                    continue;
                }

                $eval = $this->scoreEntry($needle, $entry, $fuzzyEnabled, $maxDistConfig);
                if ($eval !== null) {
                    $candidates[] = [
                        'type' => $type,
                        'id' => $entry['id'],
                        'label' => $entry['label'],
                        'sublabel' => $entry['sublabel'] ?? '',
                        'matched_text' => $eval['matched_text'],
                        'match_type' => $eval['match_type'],
                        'score' => round($eval['score'], 4),
                        'edit_distance' => $eval['edit_distance'],
                        'trigram' => round($eval['trigram'], 4),
                        'entry' => $entry,
                    ];
                }
            }

            usort($candidates, function (array $a, array $b): int {
                $rankOrder = ['exact' => 3, 'prefix' => 2, 'fuzzy' => 1];
                $ra = $rankOrder[$a['match_type']] ?? 0;
                $rb = $rankOrder[$b['match_type']] ?? 0;
                if ($ra !== $rb) {
                    return $rb <=> $ra;
                }
                if ($a['score'] !== $b['score']) {
                    return $b['score'] <=> $a['score'];
                }

                return $a['edit_distance'] <=> $b['edit_distance'];
            });

            return array_slice($candidates, 0, max(1, $limit));
        });
    }

    /**
     * Evaluasi kecocokan satu kata/frasa terhadap seluruh alias dan token entri.
     *
     * @param array<string, mixed> $entry
     * @return array{matched_text: string, match_type: string, score: float, edit_distance: int, trigram: float}|null
     */
    private function scoreEntry(string $needle, array $entry, bool $fuzzyEnabled, int $maxDistConfig): ?array
    {
        $needleLen = mb_strlen($needle, 'UTF-8');
        $allowedDist = $this->allowedEditDistance($needleLen, $maxDistConfig);

        $best = null;

        $aliases = (array) ($entry['aliases'] ?? []);
        foreach ($aliases as $alias) {
            $cand = (string) $alias;
            if ($cand === '') {
                continue;
            }
            $eval = $this->evaluatePair($needle, $cand, true, $fuzzyEnabled, $allowedDist);
            if ($eval !== null && ($best === null || $eval['score'] > $best['score'])) {
                $best = $eval;
            }
        }

        // Token-level match hanya bila needle 1 kata
        if (!str_contains($needle, ' ')) {
            $tokens = (array) ($entry['tokens'] ?? []);
            foreach ($tokens as $token) {
                $cand = (string) $token;
                if ($cand === '') {
                    continue;
                }
                $eval = $this->evaluatePair($needle, $cand, false, $fuzzyEnabled, $allowedDist);
                if ($eval !== null && ($best === null || $eval['score'] > $best['score'])) {
                    $best = $eval;
                }
            }
        }

        return $best;
    }

    /**
     * @return array{matched_text: string, match_type: string, score: float, edit_distance: int, trigram: float}|null
     */
    private function evaluatePair(
        string $needle,
        string $candidate,
        bool $isFullAlias,
        bool $fuzzyEnabled,
        int $allowedDist
    ): ?array {
        $needleLen = mb_strlen($needle, 'UTF-8');
        $candLen = mb_strlen($candidate, 'UTF-8');

        if ($needle === $candidate) {
            return [
                'matched_text' => $candidate,
                'match_type' => 'exact',
                'score' => $isFullAlias ? 1.0 : 0.95,
                'edit_distance' => 0,
                'trigram' => 1.0,
            ];
        }

        if ($needleLen >= 2 && str_starts_with($candidate, $needle)) {
            $ratio = $needleLen / max($candLen, 1);
            $score = ($isFullAlias ? 0.86 : 0.81) + (0.07 * $ratio);

            return [
                'matched_text' => $candidate,
                'match_type' => 'prefix',
                'score' => min(0.94, $score),
                'edit_distance' => 0,
                'trigram' => $this->trigramSimilarity($needle, $candidate),
            ];
        }

        if (!$fuzzyEnabled || $allowedDist <= 0 || $candLen < 3) {
            return null;
        }

        if (abs($needleLen - $candLen) > $allowedDist) {
            return null;
        }

        $dist = $this->damerauLevenshtein($needle, $candidate);
        $trigram = $this->trigramSimilarity($needle, $candidate);

        if ($dist > $allowedDist) {
            return null;
        }

        // Guard ekstra untuk panjang 4-6: cegah false positive tak mirip secara trigram bila bukan transposisi/prefix
        $maxLen = max($needleLen, $candLen, 1);
        $editSim = 1.0 - ($dist / $maxLen);
        $score = (0.52 * $editSim) + (0.26 * $trigram);
        if (!$isFullAlias) {
            $score *= 0.96;
        }

        return [
            'matched_text' => $candidate,
            'match_type' => 'fuzzy',
            'score' => min(0.79, max(0.30, $score)),
            'edit_distance' => $dist,
            'trigram' => $trigram,
        ];
    }

    public function allowedEditDistance(int $length, int $maxDistConfig = 2): int
    {
        if ($length <= 3) {
            return 0;
        }
        if ($length <= 6) {
            return min(1, $maxDistConfig);
        }

        return min(2, $maxDistConfig);
    }

    /**
     * Optimal String Alignment / Restricted Damerau-Levenshtein (transposisi bersebelahan = 1 langkah).
     */
    public function damerauLevenshtein(string $a, string $b): int
    {
        $aChars = mb_str_split($a, 1, 'UTF-8');
        $bChars = mb_str_split($b, 1, 'UTF-8');
        $lenA = count($aChars);
        $lenB = count($bChars);

        if ($lenA === 0) {
            return $lenB;
        }
        if ($lenB === 0) {
            return $lenA;
        }

        $d = [];
        for ($i = 0; $i <= $lenA; $i++) {
            $d[$i] = array_fill(0, $lenB + 1, 0);
            $d[$i][0] = $i;
        }
        for ($j = 0; $j <= $lenB; $j++) {
            $d[0][$j] = $j;
        }

        for ($i = 1; $i <= $lenA; $i++) {
            for ($j = 1; $j <= $lenB; $j++) {
                $cost = ($aChars[$i - 1] === $bChars[$j - 1]) ? 0 : 1;
                $d[$i][$j] = min(
                    $d[$i - 1][$j] + 1,
                    $d[$i][$j - 1] + 1,
                    $d[$i - 1][$j - 1] + $cost
                );

                if (
                    $i > 1 && $j > 1
                    && $aChars[$i - 1] === $bChars[$j - 2]
                    && $aChars[$i - 2] === $bChars[$j - 1]
                ) {
                    $d[$i][$j] = min($d[$i][$j], $d[$i - 2][$j - 2] + 1);
                }
            }
        }

        return $d[$lenA][$lenB];
    }

    /**
     * Kemiripan trigram Dice coefficient (0.0 s.d. 1.0) dengan padding batas kata.
     */
    public function trigramSimilarity(string $a, string $b): float
    {
        $aTrigrams = $this->extractTrigrams($a);
        $bTrigrams = $this->extractTrigrams($b);

        if (empty($aTrigrams) || empty($bTrigrams)) {
            return 0.0;
        }

        $intersection = array_intersect($aTrigrams, $bTrigrams);

        return (2.0 * count($intersection)) / (count($aTrigrams) + count($bTrigrams));
    }

    /**
     * @return array<int, string>
     */
    private function extractTrigrams(string $text): array
    {
        $padded = '  ' . $text . ' ';
        $chars = mb_str_split($padded, 1, 'UTF-8');
        $n = count($chars);
        if ($n < 3) {
            return [];
        }

        $trigrams = [];
        for ($i = 0; $i <= $n - 3; $i++) {
            $gram = $chars[$i] . $chars[$i + 1] . $chars[$i + 2];
            $trigrams[$gram] = true;
        }

        return array_keys($trigrams);
    }
}
