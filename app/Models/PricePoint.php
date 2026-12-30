<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Weekly market price for one card at one grade ("PSA 10", "BGS 9.5", "RAW").
 */
class PricePoint extends Model
{
    public $timestamps = false;

    protected $fillable = ['card_id', 'grade_key', 'price', 'recorded_on'];

    protected function casts(): array
    {
        return ['price' => 'float', 'recorded_on' => 'date'];
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }
}
