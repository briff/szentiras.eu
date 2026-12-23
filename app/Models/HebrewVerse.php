<?php

namespace SzentirasHu\Models;

use Database\Factories\HebrewVerseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A verse of the Westminster Leningrad Codex.
 *
 * Every item of `words` holds a word as Open Scriptures marks it up: the slashes of `text`
 * ("בְּ/רֵאשִׁ֖ית"), `lemma` ("b/7225") and `morph` ("HR/Ncfsa") separate the prefixes and
 * suffixes. `after` is the punctuation that follows the word, and `reading` tells apart the written
 * (ketiv) and the read (qere) form where the two differ.
 *
 * @property list<array{text: string, lemma: string, morph: string, after: string, reading?: string}> $words
 */
class HebrewVerse extends Model
{
    /** @use HasFactory<HebrewVerseFactory> */
    use HasFactory;

    public const MAQQEF = '־';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['words' => 'array'];
    }

    /**
     * @return BelongsToMany<HebrewWord, $this>
     */
    public function hebrewWords(): BelongsToMany
    {
        return $this->belongsToMany(HebrewWord::class);
    }

    /**
     * The words with the data needed to print them and to look up their meaning.
     *
     * @return list<array{printed: string, after: string, joined: bool, reading: ?string, strong: ?string, usx_code: string, chapter: int, verse: int, i: int}>
     */
    public function annotatedWords(): array
    {
        $annotatedWords = [];
        foreach ($this->words as $i => $word) {
            $annotatedWords[] = [
                'printed' => str_replace('/', '', $word['text']),
                'after' => $word['after'],
                'joined' => str_ends_with($word['after'], self::MAQQEF),
                'reading' => $word['reading'] ?? null,
                'strong' => self::strongNumber($word['lemma']),
                'usx_code' => $this->usx_code,
                'chapter' => $this->chapter,
                'verse' => $this->verse,
                'i' => $i,
            ];
        }

        return $annotatedWords;
    }

    /**
     * The extended Strong number in a lemma: "1254a" for "c/1254 a". The "+" of "m/1035+" marks a
     * name of several words. Prefixes standing with a pronoun only ("l") have no number.
     */
    public static function strongNumber(string $lemma): ?string
    {
        $parts = explode('/', $lemma);

        return preg_match('/^(\d+) ?([a-z]?)\+?$/', end($parts), $matches) ? $matches[1].$matches[2] : null;
    }
}
