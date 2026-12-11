<?php

namespace Tests\Unit;

use App\Services\Search\Lexicon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class LexiconTest extends TestCase
{
    public function test_lexicon_builds_expected_entity_types_and_synonyms(): void
    {
        Cache::flush();
        $lexicon = app(Lexicon::class);
        $payload = $lexicon->build();
        $entries = $payload['entries'];
        $stats = $payload['stats'];

        $this->assertGreaterThan(50, $stats['total']);
        $this->assertArrayHasKey('hotel', $stats['by_type']);
        $this->assertArrayHasKey('landmark', $stats['by_type']);
        $this->assertArrayHasKey('facility', $stats['by_type']);
        $this->assertArrayHasKey('city', $stats['by_type']);
        $this->assertArrayHasKey('street', $stats['by_type']);

        foreach (array_slice($entries, 0, 10) as $entry) {
            $this->assertArrayHasKey('type', $entry);
            $this->assertArrayHasKey('id', $entry);
            $this->assertArrayHasKey('label', $entry);
            $this->assertArrayHasKey('aliases', $entry);
            $this->assertArrayHasKey('tokens', $entry);
        }

        $wifi = collect($lexicon->byType('facility'))->firstWhere('id', 'fac-wifi');
        $this->assertNotNull($wifi);
        $this->assertContains('internet', $wifi['aliases']);

        $pool = collect($lexicon->byType('facility'))->firstWhere('id', 'fac-kolam-renang');
        $this->assertNotNull($pool);
        $this->assertContains('swimming', $pool['aliases']);
    }

    public function test_lexicon_flush_increments_version_and_artisan_commands_succeed(): void
    {
        $lexicon = app(Lexicon::class);
        $v1 = $lexicon->cacheVersion();

        $this->artisan('search:lexicon:flush')->assertExitCode(0);
        $this->assertSame($v1 + 1, $lexicon->cacheVersion());

        $this->artisan('search:lexicon:build')->assertExitCode(0);
        $this->assertNotEmpty($lexicon->entries());
    }
}
