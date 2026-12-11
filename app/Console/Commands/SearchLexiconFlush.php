<?php

namespace App\Console\Commands;

use App\Services\Search\Lexicon;
use Illuminate\Console\Command;

class SearchLexiconFlush extends Command
{
    protected $signature = 'search:lexicon:flush';

    protected $description = 'Bersihkan cache kamus pencarian dan naikkan versi kunci';

    public function handle(Lexicon $lexicon): int
    {
        $nextVersion = $lexicon->flush();
        $this->info("Kamus pencarian di-flush. Versi aktif sekarang: v{$nextVersion}");

        return self::SUCCESS;
    }
}
