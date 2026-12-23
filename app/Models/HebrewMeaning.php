<?php

namespace SzentirasHu\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HebrewMeaning extends Model
{
    protected $guarded = [];

    /**
     * @return BelongsTo<HebrewWord, $this>
     */
    public function hebrewWord(): BelongsTo
    {
        return $this->belongsTo(HebrewWord::class);
    }
}
