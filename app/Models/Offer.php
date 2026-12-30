<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Offer extends Model
{
    protected $fillable = ['listing_id', 'buyer_id', 'trade_item_id', 'amount', 'message', 'shipping', 'expires_at', 'status'];

    protected function casts(): array
    {
        return ['amount' => 'float', 'expires_at' => 'datetime'];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function tradeItem(): BelongsTo
    {
        return $this->belongsTo(VaultItem::class, 'trade_item_id')->withTrashed();
    }

    /** Still waiting for an answer: pending and not expired. */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', 'pending')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function isExpired(): bool
    {
        return $this->status === 'pending' && $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isOpen(): bool
    {
        return $this->status === 'pending' && ! $this->isExpired();
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->isExpired() ? 'Expired' : ucfirst($this->status);
    }
}
