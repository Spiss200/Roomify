<?php

namespace Tests\Feature;

use Tests\TestCase;

class SearchBaselineTest extends TestCase
{
    public function test_search_page_loads_successfully(): void
    {
        $this->get('/search')->assertStatus(200);
    }

    public function test_search_by_keyword_finds_expected_hotel(): void
    {
        $response = $this->get('/search?q=Grand+Sakura');
        $response->assertStatus(200);
        $response->assertSee('Grand Sakura Hotel');
    }

    public function test_search_by_explicit_landmark_filter_works(): void
    {
        $response = $this->get('/search?landmark=Istana+Maimun');
        $response->assertStatus(200);
        $response->assertSee('Istana Maimun');
    }

    public function test_search_by_facility_and_price_filters_works(): void
    {
        $response = $this->get('/search?facilities[]=fac-wifi&price_max=600000');
        $response->assertStatus(200);
    }

    public function test_search_by_min_star_filter_works(): void
    {
        $response = $this->get('/search?star=4');
        $response->assertStatus(200);
    }

    public function test_suggest_rejects_short_queries_under_three_chars(): void
    {
        $this->getJson('/suggest?q=sa')
            ->assertStatus(200)
            ->assertExactJson([]);
    }
}
