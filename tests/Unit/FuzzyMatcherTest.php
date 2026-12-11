<?php

namespace Tests\Unit;

use App\Services\Search\FuzzyMatcher;
use Tests\TestCase;

class FuzzyMatcherTest extends TestCase
{
    private FuzzyMatcher $matcher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->matcher = app(FuzzyMatcher::class);
    }

    public function test_damerau_levenshtein_treats_transposition_as_distance_one(): void
    {
        $this->assertSame(1, $this->matcher->damerauLevenshtein('amimun', 'maimun'));
        $this->assertSame(1, $this->matcher->damerauLevenshtein('sakuraa', 'sakura'));
        $this->assertSame(1, $this->matcher->damerauLevenshtein('hotl', 'hotel'));
    }

    public function test_adaptive_edit_distance_thresholds(): void
    {
        $this->assertSame(0, $this->matcher->allowedEditDistance(2));
        $this->assertSame(0, $this->matcher->allowedEditDistance(3));
        $this->assertSame(1, $this->matcher->allowedEditDistance(4));
        $this->assertSame(1, $this->matcher->allowedEditDistance(6));
        $this->assertSame(2, $this->matcher->allowedEditDistance(7));
        $this->assertSame(2, $this->matcher->allowedEditDistance(12));
    }

    public function test_prefix_match_scores_higher_than_fuzzy_match(): void
    {
        $prefix = $this->matcher->match('sakur', ['hotel'], 10);
        $fuzzy = $this->matcher->match('sakuraa', ['hotel'], 10);

        $this->assertNotEmpty($prefix);
        $this->assertNotEmpty($fuzzy);
        $this->assertSame('prefix', $prefix[0]['match_type']);
        $this->assertSame('fuzzy', $fuzzy[0]['match_type']);
        $this->assertGreaterThan($fuzzy[0]['score'], $prefix[0]['score']);
    }

    public function test_sakuraa_matches_grand_sakura_hotel(): void
    {
        $results = $this->matcher->match('sakuraa', ['hotel'], 10);

        $labels = array_column($results, 'label');
        $this->assertContains('Grand Sakura Hotel', $labels);
        $this->assertGreaterThan(1, count($results) + 1); // mengembalikan list kandidat berskor
    }

    public function test_hotl_matches_hotel_entries(): void
    {
        $results = $this->matcher->match('hotl', ['hotel'], 10);

        $this->assertNotEmpty($results);
        $this->assertSame('fuzzy', $results[0]['match_type']);
        $this->assertStringContainsStringIgnoringCase('hotel', $results[0]['label']);
    }

    public function test_maimun_and_transposition_amimun_match_istana_maimun(): void
    {
        $exactMaimun = $this->matcher->match('maimun', ['landmark'], 5);
        $this->assertNotEmpty($exactMaimun);
        $this->assertSame('Istana Maimun', $exactMaimun[0]['label']);
        $this->assertSame('exact', $exactMaimun[0]['match_type']);

        $fuzzyAmimun = $this->matcher->match('amimun', ['landmark'], 5);
        $this->assertNotEmpty($fuzzyAmimun);
        $this->assertSame('Istana Maimun', $fuzzyAmimun[0]['label']);
        $this->assertSame('fuzzy', $fuzzyAmimun[0]['match_type']);
        $this->assertSame(1, $fuzzyAmimun[0]['edit_distance']);
    }

    public function test_disabling_fuzzy_flag_skips_edit_distance_matches(): void
    {
        config()->set('search.fuzzy_enabled', false);

        $fuzzyAmimun = $this->matcher->match('amimun', ['landmark'], 5);
        $this->assertSame([], $fuzzyAmimun);

        $exactMaimun = $this->matcher->match('maimun', ['landmark'], 5);
        $this->assertNotEmpty($exactMaimun);
    }
}
