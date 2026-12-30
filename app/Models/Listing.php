<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Listing extends Model
{
    protected $fillable = ['vault_item_id', 'seller_id', 'buyer_id', 'price', 'sold_price', 'status', 'sold_at'];

    protected function casts(): array
    {
        return ['price' => 'float', 'sold_price' => 'float', 'sold_at' => 'datetime'];
    }

    public function vaultItem(): BelongsTo
    {
        return $this->belongsTo(VaultItem::class)->withTrashed();
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }
}
