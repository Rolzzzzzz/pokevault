<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\VaultItem;
use App\Services\Alerts;
use App\Services\Trade;
use App\Support\Format;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ListingController extends Controller
{
    /** "List for sale" from the card detail page */
    public function store(Request $request, VaultItem $item)
    {
        abort_unless((int) $item->user_id === (int) $request->user()->id, 404);

        $data = $this->validatePrice($request);

        if ($item->activeListing()->exists()) {
            return back()->withErrors(['price' => 'This card is already listed.']);
        }

        $listing = Listing::create([
            'vault_item_id' => $item->id,
            'seller_id' => $item->user_id,
            'price' => $data['price'],
            'status' => 'active',
        ]);
        Alerts::listed($listing);

        return redirect()->route('marketplace.index', ['tab' => 'mine'])
            ->with('status', $item->card->name.' is listed for '.Format::money($data['price']).'.');
    }

    /** Change the asking price of an active listing */
    public function update(Request $request, Listing $listing)
    {
        $this->authorizeSeller($request, $listing);
        $data = $this->validatePrice($request);

        if ($listing->status !== 'active') {
            return back()->withErrors(['price' => 'This listing is already closed.']);
        }

        $cheaper = (float) $data['price'] < $listing->price;
        $listing->update(['price' => $data['price']]);
        if ($cheaper) {
            Alerts::listed($listing); // a lower price can match new wishlists
        }

        return back()->with('status', $listing->vaultItem->card->name.' is now listed for '.Format::money($listing->price).'.');
    }

    public function destroy(Request $request, Listing $listing)
    {
        $this->authorizeSeller($request, $listing);

        if ($listing->status !== 'active') {
            return back()->withErrors(['listing' => 'This listing is already closed.']);
        }

        DB::transaction(function () use ($listing) {
            $listing->update(['status' => 'cancelled']);
            $listing->offers()->where('status', 'pending')->update(['status' => 'declined']);
        });

        return back()->with('status', 'Listing cancelled. Open offers were declined.');
    }

    /** "Buy now" */
    public function buy(Request $request, Listing $listing)
    {
        $buyer = $request->user();

        if ((int) $listing->seller_id === (int) $buyer->id) {
            return back()->withErrors(['listing' => "You can't buy your own listing."]);
        }

        // Lock the row so two people can't buy the same card at the same moment
        $sold = DB::transaction(function () use ($listing, $buyer) {
            $locked = Listing::whereKey($listing->id)->lockForUpdate()->first();
            if (! $locked || $locked->status !== 'active') {
                return null;
            }
            Trade::complete($locked, $buyer, $locked->price);

            return $locked;
        });

        if (! $sold) {
            return back()->withErrors(['listing' => 'Sorry, this card was just sold.']);
        }

        $name = $sold->vaultItem->card->name;
        Alerts::send($sold->seller, 'dollar', $name.' was sold', $buyer->name.' bought it for '.Format::money($sold->price).'.',
            route('marketplace.index', ['tab' => 'mine'], false));

        return redirect()->route('vault.show', $sold->vault_item_id)
            ->with('status', 'You bought '.$name.' for '.Format::money($sold->price).'. It is now in your vault.');
    }

    protected function validatePrice(Request $request): array
    {
        return $request->validate(['price' => ['required', 'numeric', 'min:1', 'max:1000000']]);
    }

    protected function authorizeSeller(Request $request, Listing $listing): void
    {
        abort_unless((int) $listing->seller_id === (int) $request->user()->id, 404);
    }
}
