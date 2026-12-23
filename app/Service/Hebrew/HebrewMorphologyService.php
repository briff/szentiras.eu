<?php

namespace SzentirasHu\Service\Hebrew;

/**
 * Describes Open Scriptures Hebrew morphology codes (e.g. `HC/Vqw3ms`) in Hungarian.
 *
 * The first letter of the code is the language, then comes a group for every part of the word. The
 * letters of a group stand for its grammatical properties, see `config/hebrew_morphology.php`.
 */
class HebrewMorphologyService
{
    private const PARTICIPLES = ['r', 's'];

    public function isAramaic(string $morphCode): bool
    {
        return str_starts_with($morphCode, 'A');
    }

    /**
     * @return list<string> The description of every part of the word; an unknown part gives an empty string.
     */
    public function describe(string $morphCode): array
    {
        $language = substr($morphCode, 0, 1);

        return array_map(
            fn (string $partCode): string => $this->describePart($language, $partCode),
            explode('/', substr($morphCode, 1)),
        );
    }

    private function describePart(string $language, string $code): string
    {
        $partOfSpeech = substr($code, 0, 1);

        if ($partOfSpeech === 'V') {
            $conjugation = substr($code, 2, 1);
            $description = [
                'ige',
                config("hebrew_morphology.stems.{$language}")[substr($code, 1, 1)] ?? null,
                config('hebrew_morphology.conjugations')[$conjugation] ?? null,
            ];
            $propertyNames = in_array($conjugation, self::PARTICIPLES, true)
                ? ['genders', 'numbers', 'states']
                : ['persons', 'genders', 'numbers'];
            $properties = substr($code, 3);
        } else {
            $types = config("hebrew_morphology.types.{$partOfSpeech}", []);
            $description = [$types[substr($code, 1, 1)] ?? $types[''] ?? null];
            $propertyNames = in_array($partOfSpeech, ['P', 'S'], true)
                ? ['persons', 'genders', 'numbers']
                : ['genders', 'numbers', 'states'];
            $properties = substr($code, 2);
        }

        foreach ($propertyNames as $position => $propertyName) {
            $description[] = config("hebrew_morphology.{$propertyName}")[substr($properties, $position, 1)] ?? null;
        }

        return implode(', ', array_filter($description));
    }
}
