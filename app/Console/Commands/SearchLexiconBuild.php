<?php

namespace App\Console\Commands;

use App\Services\Search\Lexicon;
use Illuminate\Console\Command;

class SearchLexiconBuild extends Command
{
    protected $signature = 'search:lexicon:build';

    protected $description = 'Bangun dan cache kamus pencarian semantik Roomify dari Fuseki/fallback JSON';

    public function handle(Lexicon $lexicon): int
    {
        $payload = $lexicon->build();
        $stats = $payload['stats'];

        $this->info(sprintf(
            'Kamus pencarian dibangun: total=%d entri, waktu=%.2f ms, versi=%d, sumber=%s',
            $stats['total'],
            $stats['build_time_ms'],
            $stats['version'],
            $stats['source']
        ));

        foreach ($stats['by_type'] as $type => $count) {
            $this->line("  - {$type}: {$count}");
        }

        return self::SUCCESS;
    }
}
