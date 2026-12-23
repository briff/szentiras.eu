<?php

namespace SzentirasHu\Service\Ai;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use SzentirasHu\Models\HebrewWord;

/**
 * Generates and stores the Hungarian dictionary entries of the Hebrew words.
 */
class HebrewWordTranslationService
{
    public function __construct(
        protected AiPromptService $aiPromptService,
    ) {}

    /**
     * The prompt names the English meaning of the word and of the words spelled the same, because the
     * dictionary form alone does not tell which of them the extended Strong number stands for.
     *
     * @param  array<string, mixed>  $configOverrides  Optional overrides (e.g. ['model' => '...'])
     * @return array{translation: array<string, mixed>, tokenUsage: int}
     */
    public function generate(HebrewWord $hebrewWord, array $configOverrides = []): array
    {
        $homographs = HebrewWord::query()
            ->where('lemma', $hebrewWord->lemma)
            ->where('language', $hebrewWord->language)
            ->whereKeyNot($hebrewWord->getKey())
            ->where('verse_count', '>', 0)
            ->orderBy('strong')
            ->get()
            ->map(fn (HebrewWord $homograph): string => "H{$homograph->strong} ({$homograph->gloss})");

        $response = $this->aiPromptService->generate(
            'hebrew_word_translation',
            false,
            [
                'strong_number' => $hebrewWord->strong,
                'language' => $hebrewWord->language === 'arc' ? 'bibliai arámi' : 'bibliai héber',
                'hebrew_word' => $hebrewWord->lemma,
                'transliteration' => $hebrewWord->transliteration,
                'part_of_speech' => $hebrewWord->part_of_speech ?? '–',
                'gloss' => $hebrewWord->gloss ?? '–',
                'homographs' => $homographs->implode(', ') ?: 'nincs',
            ],
            null,
            $configOverrides
        );

        [$responseString, $tokenUsage] = $this->aiPromptService->extractTextAndTokens($response);
        $translation = json_decode(trim(str_replace(['```json', '```'], '', $responseString)), true);
        if (! is_array($translation) || empty($translation['meanings'])) {
            throw new RuntimeException("Bad response from AI: {$responseString}");
        }

        return ['translation' => $translation, 'tokenUsage' => $tokenUsage];
    }

    /**
     * Store the entry in place of the earlier one.
     *
     * @param  array{word?: string, etymology?: string, notes?: string, meanings?: list<array{meaning: string, explanation?: string}>}  $translation
     */
    public function persist(HebrewWord $hebrewWord, array $translation, string $source): void
    {
        DB::transaction(function () use ($hebrewWord, $translation, $source): void {
            $hebrewWord->update([
                'paradigm' => $translation['word'] ?? null,
                'etymology' => $translation['etymology'] ?? null,
                'notes' => $translation['notes'] ?? null,
                'source' => $source,
            ]);
            $hebrewWord->meanings()->delete();
            $hebrewWord->meanings()->createMany(array_map(
                static fn (array $meaning, int $order): array => [
                    'order' => $order,
                    'meaning' => $meaning['meaning'],
                    'explanation' => $meaning['explanation'] ?? '',
                ],
                $translation['meanings'] ?? [],
                array_keys($translation['meanings'] ?? []),
            ));
        });
    }
}
