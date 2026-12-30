<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\User;
use App\Models\VaultItem;
use App\Models\WishlistItem;
use App\Notifications\VaultActivity;
use App\Support\Format;

/**
 * Decides who gets notified when a price changes or a card is listed.
 */
class Alerts
{
    public static function send(?User $user, string $icon, string $title, string $body, string $url): void
    {
        $user?->notify(new VaultActivity($icon, $title, $body, $url));
    }

    /** Price alerts: tell owners when a card passes the value they set. */
    public static function priceChanged(int $cardId, string $key): void
    {
        VaultItem::with(['user', 'card'])
            ->where('card_id', $cardId)
            ->withGradeKey($key)
            ->whereNotNull('price_alert')
            ->whereNull('price_alerted_at')
            ->get()
            ->each(fn (VaultItem $item) => static::checkPriceAlert($item));
    }

    public static function checkPriceAlert(VaultItem $item): void
    {
        if (! $item->price_alert || $item->price_alerted_at || $item->market_value < $item->price_alert) {
            return;
        }

        $item->forceFill(['price_alerted_at' => now()])->save();
        static::send(
            $item->user,
            'trending-up',
            $item->card->name.' passed '.Format::money($item->price_alert, 0),
            'Your '.$item->grade_text.' is now worth '.Format::money($item->market_value).'.',
            route('vault.show', $item, false),
        );
    }

    /** Wishlist alerts: tell collectors when a card they want is listed within their price. */
    public static function listed(Listing $listing): void
    {
        $item = $listing->vaultItem;

        WishlistItem::with('user')
            ->where('card_id', $item->card_id)
            ->where('user_id', '!=', $listing->seller_id)
            ->where('alert', true)
            ->where(fn ($q) => $q->whereNull('grade_key')->orWhere('grade_key', $item->grade_key))
            ->where(fn ($q) => $q->whereNull('max_price')->orWhere('max_price', '>=', $listing->price))
            ->get()
            ->unique('user_id')
            ->each(fn (WishlistItem $wish) => static::send(
                $wish->user,
                'heart',
                $item->card->name.' from your wishlist is listed',
                $item->grade_text.' for '.Format::money($listing->price).', sold by '.$listing->seller->name.'.',
                route('marketplace.index', ['listing' => $listing->id], false).'#price-check',
            ));
    }
}
