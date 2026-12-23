<?php

namespace SzentirasHu\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use SzentirasHu\Models\HebrewVerse;
use SzentirasHu\Models\HebrewWord;
use SzentirasHu\Service\Hebrew\HebrewLexiconParser;
use SzentirasHu\Service\Hebrew\HebrewTextParser;

class ImportHebrew extends Command
{
    private const CHUNK_SIZE = 500;

    /**
     * @var string
     */
    protected $signature = 'szentiras:import-hebrew
        {--refresh : Download the source files again, even if they are in the storage }
    ';

    /**
     * @var string
     */
    protected $description = 'Imports the Hebrew Old Testament and its word list. It can be repeated: the Hungarian dictionary entries are kept.';

    public function handle(HebrewTextParser $textParser, HebrewLexiconParser $lexiconParser): int
    {
        $lexicon = $lexiconParser->parse($this->sourceFile('LexicalIndex.xml', config('hebrew.lexicon_url')));
        foreach (array_keys(config('hebrew.books')) as $osisCode) {
            $this->ensureSourceFile("wlc/{$osisCode}.xml", config('hebrew.text_url')."/{$osisCode}.xml");
        }

        DB::transaction(function () use ($textParser, $lexiconParser, $lexicon): void {
            $this->saveWords($lexicon);
            HebrewVerse::query()->delete();
            foreach (config('hebrew.books') as $osisCode => $usxCode) {
                $this->saveBook($usxCode, $textParser->parse((string) Storage::get("hebrew/wlc/{$osisCode}.xml")), $lexicon, $lexiconParser);
            }
            $this->countVerses();
        });

        $this->info(HebrewVerse::query()->count().' verses and '.HebrewWord::query()->count().' words are imported.');

        return self::SUCCESS;
    }

    private function sourceFile(string $name, string $url): string
    {
        $this->ensureSourceFile($name, $url);

        return (string) Storage::get("hebrew/{$name}");
    }

    private function ensureSourceFile(string $name, string $url): void
    {
        $path = "hebrew/{$name}";
        if ($this->option('refresh') || ! Storage::exists($path)) {
            $this->line("Download {$url}");
            Storage::put($path, Http::timeout(60)->retry(3, 1000)->get($url)->throw()->body());
        }
    }

    /**
     * @param  array<array<string, mixed>>  $words
     */
    private function saveWords(array $words): void
    {
        foreach (array_chunk($words, self::CHUNK_SIZE) as $chunk) {
            HebrewWord::query()->upsert(
                $chunk,
                ['strong'],
                ['language', 'lemma', 'consonants', 'transliteration', 'normalized', 'part_of_speech', 'gloss'],
            );
        }
    }

    /**
     * @param  iterable<array{chapter: int, verse: int, words: list<array<string, string>>}>  $verses
     * @param  array<string, array<string, mixed>>  $lexicon
     */
    private function saveBook(string $usxCode, iterable $verses, array $lexicon, HebrewLexiconParser $lexiconParser): void
    {
        $rows = [];
        $strongNumbers = [];
        foreach ($verses as $verse) {
            $gepi = "{$usxCode}_{$verse['chapter']}_{$verse['verse']}";
            $rows[] = [
                'usx_code' => $usxCode,
                'chapter' => $verse['chapter'],
                'verse' => $verse['verse'],
                'gepi' => $gepi,
                'words' => json_encode($verse['words'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'created_at' => now(),
                'updated_at' => now(),
            ];
            $strongNumbers[$gepi] = array_unique(array_filter(array_map(
                HebrewVerse::strongNumber(...),
                array_column($verse['words'], 'lemma'),
            )), SORT_STRING);
        }

        foreach (array_chunk($rows, self::CHUNK_SIZE) as $chunk) {
            HebrewVerse::query()->insert($chunk);
        }

        $wordIds = $this->wordIds(array_unique(array_merge(...array_values($strongNumbers)), SORT_STRING), $lexicon, $lexiconParser);
        $verseIds = HebrewVerse::query()->where('usx_code', $usxCode)->pluck('id', 'gepi');
        $links = [];
        foreach ($strongNumbers as $gepi => $numbers) {
            foreach ($numbers as $strong) {
                if (isset($wordIds[$strong])) {
                    $links[] = ['hebrew_verse_id' => $verseIds[$gepi], 'hebrew_word_id' => $wordIds[$strong]];
                }
            }
        }
        foreach (array_chunk($links, 5000) as $chunk) {
            DB::table('hebrew_verse_hebrew_word')->insert($chunk);
        }
    }

    /**
     * The ids of the words by their number. The numbers the lexicon does not know get an entry merged
     * from their homographs, if there are any.
     *
     * @param  array<string>  $strongNumbers
     * @param  array<string, array<string, mixed>>  $lexicon
     * @return Collection<string, int>
     */
    private function wordIds(array $strongNumbers, array $lexicon, HebrewLexiconParser $lexiconParser): Collection
    {
        $merged = [];
        foreach ($strongNumbers as $strong) {
            if (isset($lexicon[$strong])) {
                continue;
            }
            $word = $lexiconParser->mergeHomographs($lexicon, $strong);
            if ($word === null) {
                $this->warn("H{$strong} is missing from the lexicon.");

                continue;
            }
            $merged[] = $word;
        }
        $this->saveWords($merged);

        return HebrewWord::query()->whereIn('strong', $strongNumbers)->pluck('id', 'strong');
    }

    private function countVerses(): void
    {
        HebrewWord::query()->update([
            'verse_count' => DB::table('hebrew_verse_hebrew_word')
                ->selectRaw('count(*)')
                ->whereColumn('hebrew_word_id', 'hebrew_words.id'),
        ]);
    }
}
