<?php

namespace Tests\Unit;

use App\Services\Search\EntityResolver;
use Tests\TestCase;

class EntityResolverTest extends TestCase
{
    private EntityResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resolver = app(EntityResolver::class);
    }

    public function test_resolves_landmark_from_free_text(): void
    {
        $res = $this->resolver->resolve('maimun');

        $this->assertSame('landmark_nearby', $res['intent']);
        $this->assertNotNull($res['landmark']);
        $this->assertSame('Istana Maimun', $res['landmark']['label']);
    }

    public function test_resolves_trigger_phrase_with_landmark_and_facility(): void
    {
        $res = $this->resolver->resolve('dekat usu kolam');

        $this->assertTrue($res['trigger_detected']);
        $this->assertSame('landmark_nearby', $res['intent']);
        $this->assertNotNull($res['landmark']);
        $this->assertSame('USU', $res['landmark']['label']);
        $this->assertNotEmpty($res['facilities']);
        $this->assertSame('fac-kolam-renang', $res['facilities'][0]['id']);
    }

    public function test_resolves_street_address_with_abbreviation(): void
    {
        $res = $this->resolver->resolve('jl. merdeka');

        $this->assertSame('address_search', $res['intent']);
        $this->assertNotEmpty($res['streets']);
        $this->assertStringContainsStringIgnoringCase('merdeka', $res['streets'][0]['label']);
    }

    public function test_resolves_facility_synonym(): void
    {
        $res = $this->resolver->resolve('wi-fi');

        $this->assertSame('facility_search', $res['intent']);
        $this->assertNotEmpty($res['facilities']);
        $this->assertSame('fac-wifi', $res['facilities'][0]['id']);
    }

    public function test_resolves_fuzzy_hotel_and_records_correction(): void
    {
        $res = $this->resolver->resolve('sakuraa');

        $this->assertSame('hotel_search', $res['intent']);
        $this->assertNotEmpty($res['hotels']);
        $this->assertSame('Grand Sakura Hotel', $res['hotels'][0]['label']);
        $this->assertNotNull($res['corrected_from']);
    }

    public function test_disabling_entity_resolution_returns_plain_text_residual(): void
    {
        $res = $this->resolver->resolve('maimun', false);

        $this->assertSame('hotel_search', $res['intent']);
        $this->assertSame([], $res['entities']);
        $this->assertSame('maimun', $res['residual_query']);
    }
}
