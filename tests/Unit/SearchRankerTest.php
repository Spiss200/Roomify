<?php

namespace Tests\Unit;

use App\Services\Search\QueryNormalizer;
use App\Services\Search\SearchRanker;
use Tests\TestCase;

class SearchRankerTest extends TestCase
{
    public function test_exact_lebih_tinggi_dari_prefix_dan_fuzzy(): void
    {
        $ranker = new SearchRanker(new QueryNormalizer());
        $hotels = [
            ['id' => 'h3', 'nama' => 'Hotel Sakura Indah', 'rating' => 4.8, 'fasilitas' => [], 'landmarks' => []],
            ['id' => 'h2', 'nama' => 'Grand Sakura Hotel Suites', 'rating' => 4.5, 'fasilitas' => [], 'landmarks' => []],
            ['id' => 'h1', 'nama' => 'Grand Sakura Hotel', 'rating' => 4.2, 'fasilitas' => [], 'landmarks' => []],
        ];
        $resolved = [
            'hotels' => [['id' => 'h3', 'score' => 0.85]],
            'facilities' => [],
            'streets' => [],
            'landmark' => null,
        ];

        $ranked = $ranker->rank($hotels, $resolved, 'grand sakura hotel', true);
        $this->assertSame('h1', $ranked[0]['id']);
        $this->assertSame('h2', $ranked[1]['id']);
        $this->assertArrayHasKey('rank_explain', $ranked[0]);
        $this->assertGreaterThan($ranked[1]['rank_explain']['total'], $ranked[0]['rank_explain']['total']);
    }

    public function test_bobot_konfigurasi_berpengaruh_pada_skor(): void
    {
        config(['search.weights.rating_normal' => 5.0]);
        $ranker = new SearchRanker(new QueryNormalizer());
        $hotels = [
            ['id' => 'a', 'nama' => 'Hotel Alpha', 'rating' => 3.0, 'fasilitas' => [], 'landmarks' => []],
            ['id' => 'b', 'nama' => 'Hotel Beta', 'rating' => 5.0, 'fasilitas' => [], 'landmarks' => []],
        ];
        $ranked = $ranker->rank($hotels, ['hotels' => [], 'facilities' => [], 'streets' => [], 'landmark' => null], '', true);
        $this->assertSame('b', $ranked[0]['id']);
        $this->assertEqualsWithDelta(5.0, $ranked[0]['rank_explain']['rating_normal'], 0.01);
    }
}
