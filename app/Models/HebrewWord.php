<?php

namespace SzentirasHu\Models;

use Database\Factories\HebrewWordFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A dictionary word of the Hebrew Old Testament, identified by its extended Strong number
 * ("1254a"), in which the letter tells apart the words that share a spelling.
 *
 * The paradigm, etymology, notes and meanings make up the Hungarian entry. They stay empty until
 * the entry is generated; `gloss` is the short English meaning of the source lexicon.
 */
class HebrewWord extends Model
{
    /** @use HasFactory<HebrewWordFactory> */
    use HasFactory;

    protected $guarded = [];

    public function getRouteKeyName(): string
    {
        return 'strong';
    }

    /**
     * @return BelongsToMany<HebrewVerse, $this>
     */
    public function hebrewVerses(): BelongsToMany
    {
        return $this->belongsToMany(HebrewVerse::class);
    }

    /**
     * @return HasMany<HebrewMeaning, $this>
     */
    public function meanings(): HasMany
    {
        return $this->hasMany(HebrewMeaning::class)->orderBy('order');
    }
}
