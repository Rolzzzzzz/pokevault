<?php

namespace App\Models;

use App\Services\Pricing;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A card a collector used to own. Saved when the card moves to another vault.
 */
class PastHolding extends Model
{
    protected $fillable = ['user_id', 'card_id', 'grade_key', 'purchase_price', 'track_price', 'owned_from', 'owned_until'];

    protected function casts(): array
    {
        return ['purchase_price' => 'float', 'track_price' => 'boolean', 'owned_from' => 'date', 'owned_until' => 'date'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }

    public function priceSeries(): array
    {
        return $this->track_price ? Pricing::series($this->card_id, $this->grade_key) : [];
    }

    public function ownedOn(CarbonInterface $date): bool
    {
        $day = $date->toDateString();

        return $this->owned_from->toDateString() <= $day && $day < $this->owned_until->toDateString();
    }
}
