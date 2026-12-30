<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CardSet extends Model
{
    protected $fillable = ['name', 'slug', 'symbol', 'year'];

    public function cards(): HasMany
    {
        return $this->hasMany(Card::class);
    }

    public function getSymbolUrlAttribute(): string
    {
        return asset('images/sets/'.($this->symbol ?: 'set-genesis-vault.svg'));
    }
}
