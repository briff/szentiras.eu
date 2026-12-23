<?php

namespace SzentirasHu\Service\Hebrew;

/**
 * Pairs the verses of the Hungarian translations with the verses of the Hebrew text, following the
 * exceptions of `hebrew.versification`.
 */
class HebrewVersification
{
    /**
     * Whether the translation numbers its verses closely enough to the Hebrew text to be paired with it.
     */
    public function supports(string $translationAbbrev): bool
    {
        return config("hebrew.versification.{$translationAbbrev}") !== null;
    }

    /**
     * The Hebrew verse number of a verse of the translation, null if it has no Hebrew counterpart.
     */
    public function toHebrew(string $translationAbbrev, string $usxCode, int $chapter, int $verse): ?int
    {
        if (! $this->supports($translationAbbrev)) {
            return null;
        }

        foreach ($this->exceptions($translationAbbrev, $usxCode, $chapter) as [$from, $to, $offset]) {
            if ($verse >= $from && $verse <= $to) {
                return $offset === null ? null : $verse + $offset;
            }
        }

        return $verse;
    }

    /**
     * The verse number in the translation of a Hebrew verse, null if it cannot be told.
     */
    public function fromHebrew(string $translationAbbrev, string $usxCode, int $chapter, int $verse): ?int
    {
        if (! $this->supports($translationAbbrev)) {
            return null;
        }

        $exceptions = $this->exceptions($translationAbbrev, $usxCode, $chapter);
        foreach ($exceptions as [$from, $to, $offset]) {
            if ($offset !== null && $verse >= $from + $offset && $verse <= $to + $offset) {
                return $verse - $offset;
            }
        }

        return $this->toHebrew($translationAbbrev, $usxCode, $chapter, $verse) === $verse ? $verse : null;
    }

    /**
     * @return list<array{0: int, 1: int, 2: ?int}>
     */
    private function exceptions(string $translationAbbrev, string $usxCode, int $chapter): array
    {
        return config("hebrew.versification.{$translationAbbrev}")["{$usxCode} {$chapter}"] ?? [];
    }
}
