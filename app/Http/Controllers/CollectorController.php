<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\User;
use App\Services\Pricing;

class CollectorController extends Controller
{
    /** Public profile: cards marked "Show on public profile" and active listings. No purchase details. */
    public function show(User $user)
    {
        $items = $user->vaultItems()->with(['card.cardSet', 'activeListing'])
            ->where(fn ($q) => $q->where('is_public', true)->orWhereHas('activeListing'))
            ->get();
        Pricing::prime($items->pluck('card_id'));

        return view('collectors.show', [
            'collector' => $user,
            'items' => $items->sortByDesc(fn ($i) => $i->guide_price ?? 0)->values(),
            'listed' => $items->filter(fn ($i) => $i->activeListing)->count(),
            'sold' => Listing::where('seller_id', $user->id)->where('status', 'sold')->count(),
            'isMe' => auth()->id() === $user->id,
        ]);
    }
}
