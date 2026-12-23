<?php

namespace SzentirasHu\Service\Hebrew;

use Illuminate\Support\Collection;
use SzentirasHu\Data\Entity\Book;
use SzentirasHu\Data\Entity\Translation;
use SzentirasHu\Models\HebrewVerse;
use SzentirasHu\Service\Reference\CanonicalReference;
use SzentirasHu\Service\Text\BookService;
use SzentirasHu\Service\Text\TextService;
use SzentirasHu\Service\Text\TranslationService;

/**
 * Reads the Hebrew Old Testament. The text has no books of its own: their names and abbreviations
 * come from the default translation.
 */
class HebrewTextService
{
    public function __construct(
        protected BookService $bookService,
        protected TextService $textService,
        protected TranslationService $translationService,
        protected HebrewVersification $versification,
    ) {}

    /**
     * @return Collection<int, Book>
     */
    public function getBooks(): Collection
    {
        return $this->bookService->getBooksForTranslation($this->translationService->getDefaultTranslation())
            ->whereIn('usx_code', config('hebrew.books'))
            ->values();
    }

    /**
     * @return Collection<int, int>
     */
    public function getChapters(string $usxCode): Collection
    {
        return HebrewVerse::query()
            ->where('usx_code', $usxCode)
            ->distinct()
            ->orderBy('chapter')
            ->pluck('chapter');
    }

    /**
     * The Hebrew counterpart of a verse of the translation, null if there is no such verse or the
     * numbering of the translation is not known to match.
     *
     * @param  string  $gepi  The verse in the translation, like GEN_1_1
     */
    public function findVerseByGepi(string $translationAbbrev, string $gepi): ?HebrewVerse
    {
        if (! preg_match('/^([A-Z0-9]{3})_(\d+)_(\d+)$/', $gepi, $matches)) {
            return null;
        }
        [, $usxCode, $chapter, $verse] = $matches;
        $hebrewNumber = $this->versification->toHebrew($translationAbbrev, $usxCode, (int) $chapter, (int) $verse);

        return $hebrewNumber === null
            ? null
            : HebrewVerse::query()->firstWhere('gepi', "{$usxCode}_{$chapter}_{$hebrewNumber}");
    }

    /**
     * The verses of a chapter in the translation, keyed by the number of their Hebrew counterparts.
     *
     * @return array<int, array{verse: int, text: string}>
     */
    public function getTranslatedChapter(Translation $translation, string $usxCode, int $chapter): array
    {
        $book = $this->translationBook($translation, $usxCode);
        if ($book === null) {
            return [];
        }

        $verses = [];
        $reference = CanonicalReference::fromString("{$book->abbrev} {$chapter}", $translation->id);
        foreach ($this->textService->getTranslatedVerses($reference, $translation) as $verseContainer) {
            foreach ($verseContainer->getParsedVerses() as $verse) {
                $number = (int) $verse->numv;
                $hebrewNumber = $this->versification->toHebrew($translation->abbrev, $usxCode, $chapter, $number);
                if ($hebrewNumber !== null) {
                    $verses[$hebrewNumber] = ['verse' => $number, 'text' => $this->plainText($verse->getText('none'))];
                }
            }
        }

        return $verses;
    }

    /**
     * The verse of the translation that belongs to a Hebrew verse.
     *
     * @return array{reference: string, text: string}|null
     */
    public function getTranslatedVerse(Translation $translation, HebrewVerse $hebrewVerse): ?array
    {
        $number = $this->versification->fromHebrew($translation->abbrev, $hebrewVerse->usx_code, $hebrewVerse->chapter, $hebrewVerse->verse);
        $book = $this->translationBook($translation, $hebrewVerse->usx_code);
        if ($number === null || $book === null) {
            return null;
        }

        $reference = CanonicalReference::fromString("{$book->abbrev} {$hebrewVerse->chapter},{$number}", $translation->id);

        return [
            'reference' => $reference->toString(),
            'text' => $this->plainText($this->textService->getPureText($reference, $translation, 'none')),
        ];
    }

    private function translationBook(Translation $translation, string $usxCode): ?Book
    {
        return $this->bookService->getBooksForTranslation($translation)->firstWhere('usx_code', $usxCode);
    }

    private function plainText(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', (string) preg_replace('/<[^>]*>/', ' ', $text)));
    }
}
