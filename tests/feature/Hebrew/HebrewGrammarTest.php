<?php

namespace SzentirasHu\Test\Hebrew;

use PHPUnit\Framework\Attributes\DataProvider;
use SzentirasHu\Models\HebrewVerse;
use SzentirasHu\Service\Hebrew\HebrewMorphologyService;
use SzentirasHu\Service\Hebrew\HebrewNormalizer;
use SzentirasHu\Service\Hebrew\HebrewVersification;
use SzentirasHu\Test\Common\TestCase;

class HebrewGrammarTest extends TestCase
{
    /**
     * @param  list<string>  $expected
     */
    #[DataProvider('morphologyCodes')]
    public function test_morphology_codes_are_described_in_hungarian(string $code, array $expected): void
    {
        $this->assertSame($expected, app(HebrewMorphologyService::class)->describe($code));
    }

    /**
     * @return array<string, array{0: string, 1: list<string>}>
     */
    public static function morphologyCodes(): array
    {
        return [
            'preposition and noun' => ['HR/Ncfsa', ['elöljárószó', 'főnév, nőnem, egyes szám, status absolutus']],
            'finite verb' => ['HVqp3ms', ['ige, qal, perfectum (qatal), 3. személy, hímnem, egyes szám']],
            'participle' => ['HVprfsa', ['ige, piél, aktív participium, nőnem, egyes szám, status absolutus']],
            'pronominal suffix' => ['HR/Sp3ms', ['elöljárószó', 'névmási rag, 3. személy, hímnem, egyes szám']],
            'aramaic stem' => ['AVqp3ms', ['ige, peal, perfectum (qatal), 3. személy, hímnem, egyes szám']],
            'unknown part' => ['HX', ['']],
        ];
    }

    public function test_aramaic_is_told_from_the_morphology_code(): void
    {
        $morphologyService = app(HebrewMorphologyService::class);

        $this->assertTrue($morphologyService->isAramaic('ANcmsd'));
        $this->assertFalse($morphologyService->isAramaic('HNcmsa'));
    }

    public function test_the_extended_strong_number_is_read_from_the_lemma(): void
    {
        $this->assertSame('7225', HebrewVerse::strongNumber('b/7225'));
        $this->assertSame('1254a', HebrewVerse::strongNumber('c/1254 a'));
        $this->assertSame('1035', HebrewVerse::strongNumber('m/1035+'));
        $this->assertNull(HebrewVerse::strongNumber('l'));
    }

    public function test_transliterations_typed_in_different_ways_fold_together(): void
    {
        $this->assertSame(HebrewNormalizer::foldTransliteration('šālôm'), HebrewNormalizer::foldTransliteration('shalom'));
        $this->assertSame(HebrewNormalizer::foldTransliteration('šālôm'), HebrewNormalizer::foldTransliteration('Salóm'));
        $this->assertSame(HebrewNormalizer::foldTransliteration('ḥeseḏ'), HebrewNormalizer::foldTransliteration('cheszed'));
    }

    public function test_vowel_points_and_accents_are_removed_from_hebrew_words(): void
    {
        $this->assertSame('בראשית', HebrewNormalizer::consonants('בְּרֵאשִׁ֖ית'));
        $this->assertSame('', HebrewNormalizer::consonants('shalom'));
    }

    public function test_the_greek_parts_of_daniel_have_no_hebrew_counterpart(): void
    {
        $versification = app(HebrewVersification::class);

        $this->assertSame(23, $versification->toHebrew('SZIT', 'DAN', 3, 23));
        $this->assertNull($versification->toHebrew('SZIT', 'DAN', 3, 24));
        $this->assertSame(24, $versification->toHebrew('SZIT', 'DAN', 3, 91));
        $this->assertSame(91, $versification->fromHebrew('SZIT', 'DAN', 3, 24));
        $this->assertSame(23, $versification->fromHebrew('SZIT', 'DAN', 3, 23));
        $this->assertSame(24, $versification->toHebrew('RUF', 'DAN', 3, 24));
    }

    public function test_translations_with_another_numbering_are_not_paired_with_the_hebrew_text(): void
    {
        $versification = app(HebrewVersification::class);

        $this->assertFalse($versification->supports('KG'));
        $this->assertNull($versification->toHebrew('KG', 'GEN', 1, 1));
        $this->assertNull($versification->fromHebrew('KG', 'GEN', 1, 1));
    }
}
