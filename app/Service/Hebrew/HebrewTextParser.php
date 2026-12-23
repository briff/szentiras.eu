<?php

namespace SzentirasHu\Service\Hebrew;

use DOMDocument;
use DOMElement;
use Generator;
use RuntimeException;

/**
 * Reads the OSIS book files of the Open Scriptures Hebrew Bible.
 */
class HebrewTextParser
{
    /**
     * @return Generator<int, array{chapter: int, verse: int, words: list<array{text: string, lemma: string, morph: string, after: string, reading?: string}>}>
     */
    public function parse(string $xml): Generator
    {
        $document = new DOMDocument;
        if ($xml === '' || ! @$document->loadXML($xml)) {
            throw new RuntimeException('The Hebrew text is not a valid XML document.');
        }

        foreach ($document->getElementsByTagNameNS('*', 'verse') as $verse) {
            [, $chapterNumber, $verseNumber] = explode('.', $verse->getAttribute('osisID'));
            $words = [];
            $this->collectWords($verse, $words);

            yield ['chapter' => (int) $chapterNumber, 'verse' => (int) $verseNumber, 'words' => $words];
        }
    }

    /**
     * Notes are skipped, except that they hold the read form (qere) of the words whose written form (ketiv) differs.
     *
     * @param  list<array{text: string, lemma: string, morph: string, after: string, reading?: string}>  $words
     */
    private function collectWords(DOMElement $parent, array &$words, ?string $reading = null): void
    {
        foreach ($parent->childNodes as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }
            if ($node->localName === 'w') {
                $wordReading = $reading ?? ($node->getAttribute('type') === 'x-ketiv' ? 'ketiv' : null);
                $words[] = [
                    'text' => $node->textContent,
                    'lemma' => $node->getAttribute('lemma'),
                    'morph' => $node->getAttribute('morph'),
                    'after' => '',
                ] + ($wordReading ? ['reading' => $wordReading] : []);
            } elseif ($node->localName === 'seg' && $words !== []) {
                $isJoined = in_array($node->getAttribute('type'), ['x-maqqef', 'x-sof-pasuq'], true);
                $words[array_key_last($words)]['after'] .= ($isJoined ? '' : ' ').$node->textContent;
            } elseif ($node->localName === 'note') {
                $this->collectWords($node, $words, $reading);
            } elseif ($node->localName === 'rdg' && $node->getAttribute('type') === 'x-qere') {
                $this->collectWords($node, $words, 'qere');
            }
        }
    }
}
