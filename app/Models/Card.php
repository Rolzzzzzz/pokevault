<?php

namespace App\Models;

use App\Support\Catalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * A card in the catalog (one row per printed card, shared by every collector).
 */
class Card extends Model
{
    protected $fillable = ['card_set_id', 'name', 'number', 'rarity', 'type', 'image', 'year', 'language'];

    public function cardSet(): BelongsTo
    {
        return $this->belongsTo(CardSet::class, 'card_set_id');
    }

    public function pricePoints(): HasMany
    {
        return $this->hasMany(PricePoint::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    /** Listings of any collector's copy of this card that are for sale right now */
    public function activeListings(): HasManyThrough
    {
        return $this->hasManyThrough(Listing::class, VaultItem::class)->where('listings.status', 'active');
    }

    /** Match every word against the card name, number or set name, e.g. "mewtwo 30th". */
    public function scopeSearch(Builder $query, string $text): Builder
    {
        foreach (preg_split('/\s+/', trim($text), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $like = '%'.addcslashes(ltrim($word, '#'), '%_\\').'%';
            $query->where(fn ($q) => $q->where('name', 'like', $like)
                ->orWhere('number', 'like', $like)
                ->orWhereHas('cardSet', fn ($s) => $s->where('name', 'like', $like)));
        }

        return $query;
    }

    public function getImageUrlAttribute(): string
    {
        return $this->image ? asset($this->image) : asset('images/placeholders/cards/card-back.svg');
    }

    public function getRarityLabelAttribute(): ?string
    {
        return Catalog::rarityLabel($this->rarity);
    }

    public function getElementIconAttribute(): ?string
    {
        $el = Catalog::element($this->type);

        return $el ? asset('images/elements/element-'.$el.'.svg') : null;
    }

    /** "30th Celebration, SIR #155" */
    public function getMetaAttribute(): string
    {
        $bits = trim(Catalog::rarityShort($this->rarity).' '.($this->number ? '#'.$this->number : ''));

        return $this->cardSet->name.($bits !== '' ? ', '.$bits : '');
    }

    /** For narrow tiles: the number comes first, so a cut-off line only loses the set name */
    public function getTileMetaAttribute(): string
    {
        $bits = trim(Catalog::rarityShort($this->rarity).' '.($this->number ? '#'.$this->number : ''));

        return ($bits !== '' ? $bits.', ' : '').$this->cardSet->name;
    }
}
