<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\Offer;
use App\Services\Alerts;
use App\Services\Trade;
use App\Support\Format;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class OfferController extends Controller
{
    /** "Make an offer" modal */
    public function store(Request $request, Listing $listing)
    {
        $me = $request->user();

        if ($listing->status !== 'active') {
            return back()->withErrors(['listing' => 'This listing is no longer available.']);
        }
        if ((int) $listing->seller_id === (int) $me->id) {
            return back()->withErrors(['listing' => "You can't make an offer on your own listing."]);
        }

        // Errors go to the "offer" bag, so the modal opens again with the typed values
        $data = Validator::make($request->all(), [
            'amount' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'trade_item_id' => ['nullable', 'integer', Rule::exists('vault_items', 'id')->where('user_id', $me->id)->whereNull('deleted_at')],
            'expires_in' => ['required', Rule::in(['24', '48', '72'])],
            'shipping' => ['required', Rule::in(['Tracked and insured', 'Standard tracked', 'Meet up'])],
            'message' => ['nullable', 'string', 'max:500'],
        ], [
            'amount.required' => 'Type an amount. Use 0 if you only offer a card.',
        ])->after(function ($validator) use ($request) {
            if ((float) $request->input('amount') <= 0 && ! $request->filled('trade_item_id')) {
                $validator->errors()->add('amount', 'Offer some cash, a card from your vault, or both.');
            }
        })->validateWithBag('offer');

        $replaced = DB::transaction(function () use ($listing, $me, $data) {
            // One open offer per listing: a new one replaces the earlier one
            $replaced = $listing->offers()->where('buyer_id', $me->id)->where('status', 'pending')->update(['status' => 'withdrawn']);

            Offer::create([
                'listing_id' => $listing->id,
                'buyer_id' => $me->id,
                'trade_item_id' => $data['trade_item_id'] ?? null,
                'amount' => $data['amount'],
                'message' => $data['message'] ?? null,
                'shipping' => $data['shipping'],
                'expires_at' => now()->addHours((int) $data['expires_in']),
                'status' => 'pending',
            ]);

            return $replaced;
        });

        $terms = Format::money((float) $data['amount']).(empty($data['trade_item_id']) ? '' : ' and a card');
        Alerts::send($listing->seller, 'trade', 'New offer on '.$listing->vaultItem->card->name, $me->name.' offers '.$terms.'.',
            route('marketplace.index', ['tab' => 'offers'], false));

        return redirect()->route('marketplace.index', ['tab' => 'offers'])
            ->with('status', 'Offer sent to '.$listing->seller->name.'. They have '.$data['expires_in'].' hours to answer.'
                .($replaced ? ' It replaces your earlier offer.' : ''));
    }

    public function accept(Request $request, Offer $offer)
    {
        $this->authorizeSeller($request, $offer);

        $error = DB::transaction(function () use ($offer) {
            $listing = Listing::whereKey($offer->listing_id)->lockForUpdate()->first();
            $offer->refresh()->load(['tradeItem', 'buyer']);

            if (! $offer->isOpen() || $listing->status !== 'active') {
                return 'This offer is no longer open.';
            }
            $trade = $offer->tradeItem;
            if ($offer->trade_item_id && (! $trade || $trade->trashed() || (int) $trade->user_id !== (int) $offer->buyer_id)) {
                return 'The card offered in trade is no longer in their vault.';
            }

            $offer->update(['status' => 'accepted']);
            Trade::complete($listing, $offer->buyer, $offer->amount, $trade);

            return null;
        });

        if ($error) {
            return back()->withErrors(['offer' => $error]);
        }

        $offer->load('listing.vaultItem.card');
        $name = $offer->listing->vaultItem->card->name;
        Alerts::send($offer->buyer, 'circle-check', 'Your offer on '.$name.' was accepted', 'The card is now in your vault.',
            route('vault.show', $offer->listing->vault_item_id, false));

        return redirect()->route('marketplace.index', ['tab' => 'offers'])
            ->with('status', 'Offer accepted. '.$name.' moved to '.$offer->buyer->name."'s vault.");
    }

    public function decline(Request $request, Offer $offer)
    {
        $this->authorizeSeller($request, $offer);

        if (! $offer->isOpen()) {
            return back()->withErrors(['offer' => 'This offer is no longer open.']);
        }

        $offer->update(['status' => 'declined']);
        Alerts::send($offer->buyer, 'close', 'Your offer on '.$offer->listing->vaultItem->card->name.' was declined',
            $offer->listing->seller->name.' did not accept '.Format::money($offer->amount).'. You can send a new offer.',
            route('marketplace.index', ['listing' => $offer->listing_id], false).'#price-check');

        return back()->with('status', 'Offer declined.');
    }

    public function withdraw(Request $request, Offer $offer)
    {
        abort_unless((int) $offer->buyer_id === (int) $request->user()->id, 404);

        if ($offer->status !== 'pending') {
            return back()->withErrors(['offer' => 'This offer was already answered.']);
        }

        $offer->update(['status' => 'withdrawn']);

        return back()->with('status', 'Offer withdrawn.');
    }

    protected function authorizeSeller(Request $request, Offer $offer): void
    {
        $offer->load('listing');
        abort_unless((int) $offer->listing->seller_id === (int) $request->user()->id, 404);
    }
}
