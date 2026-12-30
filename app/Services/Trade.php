<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\Offer;
use App\Models\Sale;
use App\Models\User;
use App\Models\VaultItem;
use App\Support\Format;

/**
 * Moves cards between vaults when a listing is bought or an offer is accepted.
 * Always call inside DB::transaction().
 */
class Trade
{
    public const PROTECTION_FEE = 0.015;

    public static function complete(Listing $listing, User $buyer, float $cash, ?VaultItem $tradeItem = null): void
    {
        $item = $listing->vaultItem;
        $sellerId = $listing->seller_id;
        // A traded card counts at its price guide value. Without one, it covers the rest of the asking price.
        $tradeValue = $tradeItem ? ($tradeItem->guide_price ?? max(0.0, $listing->price - $cash)) : 0.0;

        // The listed card goes to the buyer
        $item->update([
            'user_id' => $buyer->id,
            'purchase_price' => round($cash + $tradeValue, 2),
            'fees' => round($cash * static::PROTECTION_FEE, 2),
            'purchased_at' => now()->toDateString(),
            'purchased_from' => 'PokéVault Market',
            'storage_location' => null,
            'price_alert' => null,
            'price_alerted_at' => null,
            'track_price' => true,
            'notes' => null,
            'is_public' => false,
        ]);

        // The card offered in trade goes to the seller
        if ($tradeItem) {
            static::release($tradeItem);
            $tradeItem->update([
                'user_id' => $sellerId,
                'purchase_price' => round($tradeValue, 2),
                'fees' => 0,
                'purchased_at' => now()->toDateString(),
                'purchased_from' => 'Trade on PokéVault',
                'storage_location' => null,
                'price_alert' => null,
                'price_alerted_at' => null,
                'track_price' => true,
                'notes' => null,
                'is_public' => false,
            ]);
        }

        $listing->update(['status' => 'sold', 'sold_price' => round($cash + $tradeValue, 2), 'buyer_id' => $buyer->id, 'sold_at' => now()]);

        // Close everything else that depended on this card, and tell the collectors who were waiting
        $listing->offers()->open()->with('buyer')->get()->where('buyer_id', '!=', $buyer->id)->each(fn (Offer $o) => Alerts::send(
            $o->buyer, 'close', $item->card->name.' was sold to someone else', 'Your offer of '.Format::money($o->amount).' is closed.',
            route('prices.show', $item->card_id, false),
        ));
        $listing->offers()->where('status', 'pending')->update(['status' => 'declined']);
        Offer::where('trade_item_id', $item->id)->where('status', 'pending')->update(['status' => 'withdrawn']);

        Sale::create([
            'card_id' => $item->card_id,
            'grade_key' => $item->grade_key,
            'price' => round($cash + $tradeValue, 2),
            'source' => 'PokéVault Market',
            'sold_at' => now(),
            'buyer_id' => $buyer->id,
            'seller_id' => $sellerId,
        ]);

        // Every completed sale feeds the price guide, which can set off price alerts
        Pricing::recordSale($item->card_id, $item->grade_key);
        Alerts::priceChanged($item->card_id, $item->grade_key);
    }

    /** Close every listing and open offer that involves a card, before it moves or is removed. */
    public static function release(VaultItem $item): void
    {
        $listings = Listing::where('vault_item_id', $item->id)->where('status', 'active')->pluck('id');
        Offer::whereIn('listing_id', $listings)->where('status', 'pending')->update(['status' => 'declined']);
        Listing::whereIn('id', $listings)->update(['status' => 'cancelled']);
        Offer::where('trade_item_id', $item->id)->where('status', 'pending')->update(['status' => 'withdrawn']);
    }
}
