<?php

namespace Tests\Unit;

use App\Services\Search\QueryNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class QueryNormalizerTest extends TestCase
{
    private QueryNormalizer $normalizer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->normalizer = new QueryNormalizer();
    }

    public static function abbreviationProvider(): array
    {
        return [
            'jl' => ['jl merdeka', 'jalan merdeka', ['jalan', 'merdeka']],
            'jl dot' => ['jl. merdeka', 'jalan merdeka', ['jalan', 'merdeka']],
            'jl dot no space' => ['jl.merdeka', 'jalan merdeka', ['jalan', 'merdeka']],
            'jln' => ['jln maimun', 'jalan maimun', ['jalan', 'maimun']],
            'jalan' => ['jalan sudirman', 'jalan sudirman', ['jalan', 'sudirman']],
            'gg' => ['gg melati', 'gang melati', ['gang', 'melati']],
            'gg dot' => ['gg. melati', 'gang melati', ['gang', 'melati']],
            'gang' => ['gang mawar', 'gang mawar', ['gang', 'mawar']],
            'no' => ['no 10', 'nomor 10', ['nomor', '10']],
            'no dot' => ['no. 10', 'nomor 10', ['nomor', '10']],
            'nomor' => ['nomor 10', 'nomor 10', ['nomor', '10']],
            'km' => ['km 5', 'kilometer 5', ['kilometer', '5']],
            'km dot' => ['km. 5', 'kilometer 5', ['kilometer', '5']],
            'komp' => ['komp cemara', 'komplek cemara', ['komplek', 'cemara']],
            'komplek' => ['komplek tasbi', 'komplek tasbi', ['komplek', 'tasbi']],
            'apt' => ['apt sentral', 'apartemen sentral', ['apartemen', 'sentral']],
            'apartemen' => ['apartemen podomoro', 'apartemen podomoro', ['apartemen', 'podomoro']],
            'sim' => ['sim pos', 'simpang pos', ['simpang', 'pos']],
            'simpang' => ['simpang limun', 'simpang limun', ['simpang', 'limun']],
        ];
    }

    #[DataProvider('abbreviationProvider')]
    public function test_it_expands_indonesian_abbreviations(string $input, string $expectedNormalized, array $expectedTokens): void
    {
        $result = $this->normalizer->normalize($input);

        $this->assertSame($input, $result['original']);
        $this->assertSame($expectedNormalized, $result['normalized']);
        $this->assertSame($expectedTokens, $result['tokens']);
    }

    public function test_it_normalizes_unicode_quotes_hyphens_and_excess_punctuation(): void
    {
        $input = "  “Grand\u{2013}Sakura”   Hotel!!!   Wi\u{2014}Fi  ";
        $result = $this->normalizer->normalize($input);

        $this->assertSame('grand-sakura hotel wi-fi', $result['normalized']);
        $this->assertSame(['grand-sakura', 'hotel', 'wi-fi'], $result['tokens']);
    }

    public function test_it_does_not_corrupt_partial_word_matches(): void
    {
        $result = $this->normalizer->normalize('simple hotel');

        $this->assertSame('simple hotel', $result['normalized']);
        $this->assertSame(['simple', 'hotel'], $result['tokens']);
    }

    public function test_it_handles_nfkc_fullwidth_characters(): void
    {
        if (!class_exists(\Normalizer::class)) {
            $this->markTestSkipped('intl extension not installed');
        }

        $result = $this->normalizer->normalize('Ｊａｌａｎ Ｍｅｒｄｅｋａ');

        $this->assertSame('jalan merdeka', $result['normalized']);
        $this->assertSame(['jalan', 'merdeka'], $result['tokens']);
    }
}
