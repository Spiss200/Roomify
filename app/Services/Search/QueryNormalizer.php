<?php

namespace App\Services\Search;

/**
 * Menormalkan kueri pencarian teks bebas menjadi bentuk kanonik dan daftar token.
 */
class QueryNormalizer
{
    /**
     * Normalisasi kueri: NFKC Unicode, penyeragaman tanda hubung & kutip,
     * pembersihan tanda baca berlebih, serta ekspansi singkatan Indonesia.
     *
     * @return array{original: string, normalized: string, tokens: array<int, string>}
     */
    public function normalize(string $query): array
    {
        $original = $query;

        // Hapus karakter kontrol ASCII (kecuali spasi)
        $clean = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $query) ?? '';

        // Normalisasi Unicode NFKC bila ekstensi intl tersedia
        if (class_exists(\Normalizer::class)) {
            $nfkc = \Normalizer::normalize($clean, \Normalizer::FORM_KC);
            if (is_string($nfkc)) {
                $clean = $nfkc;
            }
        }

        // Samakan varian kutip & tanda hubung Unicode ke ASCII
        $clean = strtr($clean, [
            "\u{2018}" => "'",
            "\u{2019}" => "'",
            "\u{201A}" => "'",
            "\u{201B}" => "'",
            "\u{201C}" => '"',
            "\u{201D}" => '"',
            "\u{201E}" => '"',
            "\u{201F}" => '"',
            "\u{2010}" => '-',
            "\u{2011}" => '-',
            "\u{2012}" => '-',
            "\u{2013}" => '-',
            "\u{2014}" => '-',
            "\u{2015}" => '-',
            "\u{2212}" => '-',
        ]);

        $clean = mb_strtolower(trim($clean), 'UTF-8');

        // Pertahankan tanda hubung di dalam kata (mis. wi-fi), ubah tanda baca lain jadi spasi
        // Kecuali titik yang langsung mengikuti singkatan yang dikenali (mis. jl., gg., no., km.)
        $abbreviations = $this->abbreviationMap();
        $clean = $this->expandDottedAbbreviations($clean, $abbreviations);

        // Hapus tanda baca berlebih; biarkan alfanumerik Unicode, spasi, dan tanda hubung intra-kata
        $clean = preg_replace('/[^\p{L}\p{N}\s\-]+/u', ' ', $clean) ?? '';
        $clean = preg_replace('/(?<!\p{L})-|-(?!\p{L})/u', ' ', $clean) ?? '';
        $clean = preg_replace('/\s+/u', ' ', trim($clean)) ?? '';

        if ($clean === '') {
            return [
                'original' => $original,
                'normalized' => '',
                'tokens' => [],
            ];
        }

        $rawTokens = explode(' ', $clean);
        $tokens = [];
        foreach ($rawTokens as $token) {
            if ($token === '') {
                continue;
            }
            $mapped = $abbreviations[$token] ?? $token;
            $tokens[] = $mapped;
        }

        // Batasi token bila terlalu panjang (default 12 pada S8)
        $maxTokens = max(1, (int) config('search.max_tokens', 12));
        if (count($tokens) > $maxTokens) {
            $tokens = array_slice($tokens, 0, $maxTokens);
        }

        return [
            'original' => $original,
            'normalized' => implode(' ', $tokens),
            'tokens' => array_values($tokens),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function abbreviationMap(): array
    {
        $configured = config('search.abbreviations', []);
        if (!is_array($configured) || empty($configured)) {
            return [
                'jl' => 'jalan',
                'jl.' => 'jalan',
                'jln' => 'jalan',
                'jln.' => 'jalan',
                'jalan' => 'jalan',
                'gg' => 'gang',
                'gg.' => 'gang',
                'gang' => 'gang',
                'no' => 'nomor',
                'no.' => 'nomor',
                'nomor' => 'nomor',
                'km' => 'kilometer',
                'km.' => 'kilometer',
                'komp' => 'komplek',
                'komp.' => 'komplek',
                'komplek' => 'komplek',
                'apt' => 'apartemen',
                'apt.' => 'apartemen',
                'apartemen' => 'apartemen',
                'sim' => 'simpang',
                'sim.' => 'simpang',
                'simpang' => 'simpang',
            ];
        }

        $normalizedMap = [];
        foreach ($configured as $abbr => $target) {
            $normalizedMap[mb_strtolower(trim((string) $abbr), 'UTF-8')] = mb_strtolower(trim((string) $target), 'UTF-8');
        }

        return $normalizedMap;
    }

    /**
     * Ekspansi singkatan bertitik sebelum titik dihapus (termasuk kasus tanpa spasi seperti "jl.merdeka" atau "no.10").
     *
     * @param array<string, string> $abbreviations
     */
    private function expandDottedAbbreviations(string $text, array $abbreviations): string
    {
        $dottedKeys = [];
        foreach (array_keys($abbreviations) as $key) {
            $base = rtrim($key, '.');
            if ($base !== '') {
                $dottedKeys[$base] = $abbreviations[$key];
            }
        }

        if (empty($dottedKeys)) {
            return $text;
        }

        // Urutkan terpanjang lebih dulu supaya "jln" diproses sebelum "jl"
        $keys = array_keys($dottedKeys);
        usort($keys, fn(string $a, string $b) => mb_strlen($b) <=> mb_strlen($a));
        $pattern = '/(?<![\p{L}\p{N}])(' . implode('|', array_map(fn($k) => preg_quote($k, '/'), $keys)) . ')\.(\s*)/u';

        return preg_replace_callback($pattern, function (array $m) use ($dottedKeys): string {
            $replacement = $dottedKeys[$m[1]] ?? $m[1];

            return $replacement . ' ';
        }, $text) ?? $text;
    }
}
