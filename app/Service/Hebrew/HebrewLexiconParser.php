<?php

namespace SzentirasHu\Service\Hebrew;

use DOMDocument;
use DOMXPath;
use RuntimeException;

/**
 * Reads the lexical index of the Open Scriptures Hebrew Lexicon, which gives the dictionary form,
 * transliteration, part of speech and a short English meaning for the extended Strong numbers.
 */
class HebrewLexiconParser
{
    /**
     * Entries that stand under a wrong Strong number in the index: הֵנָּה (they) is 2007, not 2004.
     */
    private const CORRECTED_NUMBERS = ['dcm' => '2007'];

    /**
     * @return array<string, array{strong: string, language: string, lemma: string, consonants: string, transliteration: string, normalized: string, part_of_speech: ?string, gloss: ?string}>
     */
    public function parse(string $xml): array
    {
        $document = new DOMDocument;
        if ($xml === '' || ! @$document->loadXML($xml)) {
            throw new RuntimeException('The Hebrew lexicon is not a valid XML document.');
        }

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('l', (string) $document->documentElement->namespaceURI);

        $words = [];
        foreach ($document->getElementsByTagNameNS('*', 'entry') as $entry) {
            if (! $xpath->evaluate('boolean(l:xref/@strong)', $entry)) {
                continue;
            }
            $strong = self::CORRECTED_NUMBERS[$entry->getAttribute('id')]
                ?? $xpath->evaluate('concat(l:xref/@strong, l:xref/@aug)', $entry);
            if (isset($words[$strong])) {
                continue;
            }

            $lemma = trim($xpath->evaluate('string(l:w)', $entry));
            $transliteration = $xpath->evaluate('string(l:w/@xlit)', $entry);
            $words[$strong] = [
                'strong' => $strong,
                'language' => $xpath->evaluate('string(ancestor::l:part/@xml:lang)', $entry) === 'arc' ? 'arc' : 'heb',
                'lemma' => $lemma,
                'consonants' => HebrewNormalizer::consonants($lemma),
                'transliteration' => $transliteration,
                'normalized' => HebrewNormalizer::foldTransliteration($transliteration),
                'part_of_speech' => $xpath->evaluate('string(l:pos)', $entry) ?: null,
                'gloss' => $xpath->evaluate('string(l:def)', $entry) ?: null,
            ];
        }

        return $words;
    }

    /**
     * A few words of the text carry a number without its letter, though the lexicon knows it only with
     * one. Such a number gets an entry of its own with the meanings of all its words.
     *
     * @param  array<string, array<string, mixed>>  $words
     * @return array<string, mixed>|null
     */
    public function mergeHomographs(array $words, string $strong): ?array
    {
        $homographs = array_filter($words, fn (array $word): bool => rtrim($word['strong'], 'a..z') === $strong);
        if ($homographs === []) {
            return null;
        }

        $glosses = array_unique(array_filter(array_column($homographs, 'gloss')));

        return ['strong' => $strong, 'gloss' => implode('; ', $glosses) ?: null] + reset($homographs);
    }
}
