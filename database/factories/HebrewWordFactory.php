<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use SzentirasHu\Models\HebrewWord;

/**
 * @extends Factory<HebrewWord>
 */
class HebrewWordFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'strong' => (string) fake()->unique()->numberBetween(1, 8674),
            'language' => 'heb',
            'lemma' => 'דָּבָר',
            'consonants' => 'דבר',
            'transliteration' => 'dābār',
            'normalized' => 'davar',
            'part_of_speech' => 'N',
            'gloss' => 'word',
            'verse_count' => 1,
        ];
    }
}
