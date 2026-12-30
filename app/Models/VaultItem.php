<?php

namespace App\Models;

use App\Services\Pricing;
use App\Support\Grading;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One physical card owned by a collector (graded slab or raw card).
 */
class VaultItem extends Model
{
    // Removed cards keep their row, so sold listings and past offers can still show them
    use SoftDeletes;

    protected $fillable = [
        'user_id', 'card_id', 'grader', 'grade', 'grade_label', 'cert_number', 'condition', 'finish',
        'front_image', 'back_image', 'purchase_price', 'fees', 'purchased_at', 'purchased_from',
        'storage_location', 'notes', 'price_alert', 'track_price', 'is_public',
    ];

    protected function casts(): array
    {
        return [
            'grade' => 'float',
            'purchase_price' => 'float',
            'fees' => 'float',
            'price_alert' => 'float',
            'price_alerted_at' => 'datetime',
            'purchased_at' => 'date',
            'track_price' => 'boolean',
            'is_public' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    public function activeListing(): HasOne
    {
        return $this->hasOne(Listing::class)->where('status', 'active');
    }

    /** When a card moves to another vault, remember how long the previous owner had it. */
    protected static function booted(): void
    {
        static::updating(function (VaultItem $item) {
            if ($item->isDirty('user_id')) {
                PastHolding::create([
                    'user_id' => $item->getOriginal('user_id'),
                    'card_id' => $item->card_id,
                    'grade_key' => $item->grade_key,
                    'purchase_price' => $item->getOriginal('purchase_price'),
                    'track_price' => $item->getOriginal('track_price'),
                    'owned_from' => $item->getOriginal('purchased_at') ?? $item->getOriginal('created_at') ?? now(),
                    'owned_until' => now(),
                ]);
            }
        });
    }

    /** Filter by a grade key such as "PSA 10" or "RAW". */
    public function scopeWithGradeKey(Builder $query, string $key): Builder
    {
        [$grader, $grade] = Grading::split($key);

        return $grader
            ? $query->where('grader', $grader)->where('grade', $grade)
            : $query->whereNull('grader');
    }

    public function isGraded(): bool
    {
        return ! empty($this->grader);
    }

    public function getGradeKeyAttribute(): string
    {
        return Grading::key($this->grader, $this->grade);
    }

    /** "PSA 10" or "Raw NM" */
    public function getGradeTextAttribute(): string
    {
        return $this->isGraded()
            ? $this->grader.' '.Grading::fmt($this->grade)
            : 'Raw '.($this->condition ?: 'NM');
    }

    /** Price guide value, or null when nobody has sold this card and grade yet. Safe to show to anyone. */
    public function getGuidePriceAttribute(): ?float
    {
        return Pricing::value($this->card_id, $this->grade_key);
    }

    /** Weekly prices used for this card. Empty when the owner turned price tracking off. */
    public function priceSeries(): array
    {
        return $this->track_price ? Pricing::series($this->card_id, $this->grade_key) : [];
    }

    /** Was this card already in the vault on a date? Without a purchase date, it counts from the day it was added. */
    public function ownedOn(CarbonInterface $date): bool
    {
        $since = $this->purchased_at ?? $this->created_at;

        return ! $since || $since->toDateString() <= $date->toDateString();
    }

    /**
     * What the card counts for in the owner's vault. Falls back to the price paid,
     * so only show this to the owner. Use guide_price for everyone else.
     */
    public function getMarketValueAttribute(): float
    {
        $series = $this->priceSeries();

        return $series ? $series[count($series) - 1]['price'] : (float) $this->purchase_price;
    }

    /** Percent change over the last 30 days. */
    public function getChangeAttribute(): float
    {
        return $this->track_price ? (Pricing::change($this->card_id, $this->grade_key) ?? 0.0) : 0.0;
    }

    public function getCostAttribute(): float
    {
        return (float) $this->purchase_price + (float) $this->fees;
    }

    public function getProfitAttribute(): float
    {
        return $this->market_value - $this->cost;
    }

    public function getFrontUrlAttribute(): string
    {
        return $this->front_image ? asset('storage/'.$this->front_image) : $this->card->image_url;
    }

    public function getBackUrlAttribute(): string
    {
        return $this->back_image ? asset('storage/'.$this->back_image) : asset('images/placeholders/cards/card-back.svg');
    }
}
