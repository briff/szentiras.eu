<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use SzentirasHu\Models\HebrewVerse;

/**
 * @extends Factory<HebrewVerse>
 */
class HebrewVerseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'usx_code' => 'GEN',
            'chapter' => 1,
            'verse' => fake()->unique()->numberBetween(1, 999),
            'gepi' => fn (array $attributes): string => "{$attributes['usx_code']}_{$attributes['chapter']}_{$attributes['verse']}",
            'words' => [
                ['text' => 'בְּ/רֵאשִׁ֖ית', 'lemma' => 'b/7225', 'morph' => 'HR/Ncfsa', 'after' => ''],
                ['text' => 'בָּרָ֣א', 'lemma' => '1254 a', 'morph' => 'HVqp3ms', 'after' => ''],
                ['text' => 'אֱלֹהִ֑ים', 'lemma' => '430', 'morph' => 'HNcmpa', 'after' => '׃'],
            ],
        ];
    }
}
