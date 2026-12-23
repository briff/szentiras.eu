<?php

namespace SzentirasHu\Test\Hebrew;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use SzentirasHu\Models\HebrewVerse;
use SzentirasHu\Models\HebrewWord;
use SzentirasHu\Test\Common\TestCase;

class ImportHebrewTest extends TestCase
{
    use RefreshDatabase;

    private const LEXICON = <<<'XML'
        <?xml version="1.0" encoding="UTF-8"?>
        <index xmlns="http://openscriptures.github.com/morphhb/namespace">
            <part xml:lang="heb">
                <entry id="aaa"><w xlit="rēʾšît">רֵאשִׁית</w><pos>N</pos><def>beginning</def><xref strong="7225"/></entry>
                <entry id="aab"><w xlit="bārāʾ">בָּרָא</w><pos>V</pos><def>shape</def><xref strong="1254" aug="a"/></entry>
                <entry id="aac"><w xlit="bārāʾ">בָּרָא</w><pos>V</pos><def>be fat</def><xref strong="1254" aug="b"/></entry>
                <entry id="aad"><w xlit="raʿ">רַע</w><pos>A</pos><def>bad</def><xref strong="7451" aug="a"/></entry>
                <entry id="aae"><w xlit="raʿ">רַע</w><pos>N</pos><def>evil</def><xref strong="7451" aug="b"/></entry>
                <entry id="aaf"><w xlit="x">א</w></entry>
            </part>
            <part xml:lang="arc">
                <entry id="xaa"><w xlit="ʾăbâ">אֲבָה</w><pos>N</pos><def>father</def><xref strong="2"/></entry>
            </part>
        </index>
        XML;

    private const BOOK = <<<'XML'
        <?xml version="1.0" encoding="UTF-8"?>
        <osis xmlns="http://www.bibletechnologies.net/2003/OSIS/namespace"><osisText><div type="book" osisID="Gen"><chapter osisID="Gen.1">
            <verse osisID="Gen.1.1"><w lemma="b/7225" morph="HR/Ncfsa">בְּ/רֵאשִׁ֖ית</w> <w lemma="1254 a" morph="HVqp3ms">בָּרָ֣א</w><seg type="x-maqqef">־</seg><w lemma="7451" morph="HAamsa">רַ֑ע</w><seg type="x-sof-pasuq">׃</seg></verse>
            <verse osisID="Gen.1.2"><w type="x-ketiv" lemma="1254 a" morph="HVqp3ms">ברא</w><note type="variant"><catchWord>ברא</catchWord><rdg type="x-qere"><w lemma="1254 a" morph="HVqp3ms">בָּרָ֣א</w></rdg></note> <w lemma="l" morph="HR/Sp3ms">ל/וֹ</w><note>editor's note</note></verse>
        </chapter></div></osisText></osis>
        XML;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake();
        config(['hebrew.books' => ['Gen' => 'GEN'], 'hebrew.text_url' => 'https://example.com/wlc', 'hebrew.lexicon_url' => 'https://example.com/lexicon.xml']);
        Http::preventStrayRequests();
        Http::fake([
            'example.com/wlc/Gen.xml' => Http::response(self::BOOK),
            'example.com/lexicon.xml' => Http::response(self::LEXICON),
        ]);
    }

    public function test_verses_are_imported_with_their_analysis(): void
    {
        $this->artisan('szentiras:import-hebrew')->assertSuccessful();

        $verse = HebrewVerse::query()->firstWhere('gepi', 'GEN_1_1');
        $this->assertSame(['GEN', 1, 1], [$verse->usx_code, $verse->chapter, $verse->verse]);
        $this->assertEquals(['text' => 'בְּ/רֵאשִׁ֖ית', 'lemma' => 'b/7225', 'morph' => 'HR/Ncfsa', 'after' => ''], $verse->words[0]);

        $annotatedWords = $verse->annotatedWords();
        $this->assertSame('בְּרֵאשִׁ֖ית', $annotatedWords[0]['printed']);
        $this->assertFalse($annotatedWords[0]['joined']);
        $this->assertTrue($annotatedWords[1]['joined']);
        $this->assertSame('׃', $annotatedWords[2]['after']);
        $this->assertSame(['1254a', '7225', '7451'], $verse->hebrewWords()->orderBy('strong')->pluck('strong')->all());
    }

    public function test_the_written_and_the_read_form_are_both_kept(): void
    {
        $this->artisan('szentiras:import-hebrew')->assertSuccessful();

        $annotatedWords = HebrewVerse::query()->firstWhere('gepi', 'GEN_1_2')->annotatedWords();

        $this->assertSame(['ketiv', 'qere', null], array_column($annotatedWords, 'reading'));
        $this->assertSame(['1254a', '1254a', null], array_column($annotatedWords, 'strong'));
    }

    public function test_words_are_imported_by_their_extended_strong_number(): void
    {
        $this->artisan('szentiras:import-hebrew')->assertSuccessful();

        $word = HebrewWord::query()->firstWhere('strong', '1254a');
        $this->assertSame(['heb', 'ברא', 'shape', 2], [$word->language, $word->consonants, $word->gloss, $word->verse_count]);
        $this->assertSame(0, HebrewWord::query()->firstWhere('strong', '1254b')->verse_count);
        $this->assertSame('arc', HebrewWord::query()->firstWhere('strong', '2')->language);
        $this->assertSame('bad; evil', HebrewWord::query()->firstWhere('strong', '7451')->gloss);
    }

    public function test_repeated_import_keeps_the_hungarian_entries_and_does_not_download_again(): void
    {
        $this->artisan('szentiras:import-hebrew')->assertSuccessful();
        $word = HebrewWord::query()->firstWhere('strong', '1254a');
        $word->update(['paradigm' => 'szócikk']);
        $word->meanings()->create(['order' => 0, 'meaning' => 'teremt', 'explanation' => '']);

        $this->artisan('szentiras:import-hebrew')->assertSuccessful();

        $word->refresh();
        $this->assertSame('szócikk', $word->paradigm);
        $this->assertSame(['teremt'], $word->meanings()->pluck('meaning')->all());
        $this->assertSame(2, $word->hebrewVerses()->count());
        $this->assertSame(2, HebrewVerse::query()->count());
        Http::assertSentCount(2);
    }

    public function test_a_number_missing_from_the_lexicon_is_reported(): void
    {
        Storage::put('hebrew/wlc/Gen.xml', str_replace('b/7225', 'b/9999', self::BOOK));

        $this->artisan('szentiras:import-hebrew')
            ->expectsOutputToContain('H9999 is missing from the lexicon.')
            ->assertSuccessful();

        $this->assertDatabaseMissing('hebrew_words', ['strong' => '9999']);
    }
}
