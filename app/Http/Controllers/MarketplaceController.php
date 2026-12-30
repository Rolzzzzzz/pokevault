<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Models\CardSet;
use App\Models\Listing;
use App\Models\Offer;
use App\Models\Sale;
use App\Models\User;
use App\Services\Pricing;
use App\Support\Grading;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class MarketplaceController extends Controller
{
    /** Page 5: marketplace and trade hub (tabs: listings, offers, wishlist, mine). Guests can browse the listings. */
    public function index(Request $request)
    {
        $me = $request->user();
        $tab = in_array($request->query('tab'), ['listings', 'offers', 'wishlist', 'mine'], true) ? $request->query('tab') : 'listings';
        if (! $me && $tab !== 'listings') {
            return redirect()->guest(route('login'));
        }

        $listings = $this->listings($request, $me);
        $selected = null;
        if ($tab === 'listings') {
            if ($id = $request->integer('listing')) {
                $selected = Listing::active()->with($this->with())->find($id);
            }
            $selected ??= $listings->first();
        }

        $incoming = $me ? $this->incoming($me) : collect();
        $outgoing = $me ? $this->outgoing($me) : collect();
        $wishlist = $me ? $this->wishlist($me) : collect();
        $mine = $me ? $this->mine($me) : collect();
        $tradeItems = $me ? $me->vaultItems()->with('card.cardSet')->whereDoesntHave('activeListing')->get() : collect();

        // One query for every price shown on the page
        Pricing::prime(collect([$listings->getCollection(), $mine])->flatten()->map(fn ($l) => $l->vaultItem->card_id)
            ->merge($tradeItems->pluck('card_id')));

        return view('marketplace.index', [
            'tab' => $tab,
            'sort' => (string) $request->query('sort', 'newest'),
            'listings' => $listings,
            'selected' => $selected,
            'priceCheck' => $selected ? $this->priceCheck($selected) : null,
            'incoming' => $incoming,
            'outgoing' => $outgoing,
            'history' => $tab === 'offers' ? $this->offerHistory($me) : collect(),
            'wishlist' => $wishlist,
            'mine' => $mine,
            'sold' => $tab === 'mine' ? $this->closed($me, 'seller_id') : collect(),
            'bought' => $tab === 'mine' ? $this->closed($me, 'buyer_id') : collect(),
            'sets' => CardSet::has('cards')->orderBy('name')->get(),
            'cards' => $tab === 'wishlist' ? Card::with('cardSet')->orderBy('name')->orderBy('number')->get() : collect(),
            'gradeKeys' => Grading::keys(),
            'tradeItems' => $tradeItems,
            'wishedCards' => $wishlist->pluck('card_id'),
        ]);
    }

    protected function with(): array
    {
        return [
            'vaultItem.card.cardSet',
            'seller' => fn ($q) => $q->withCount(['listings as sold_count' => fn ($l) => $l->where('status', 'sold')]),
        ];
    }

    /** Active listings from other collectors, with the filters from the URL */
    protected function listings(Request $request, ?User $me)
    {
        $query = Listing::active()->with($this->with())->when($me, fn ($q) => $q->where('seller_id', '!=', $me->id));

        if ($grader = (string) $request->query('grader')) {
            $query->whereHas('vaultItem', function ($q) use ($grader) {
                $grader === 'raw' ? $q->whereNull('grader') : $q->where('grader', strtoupper($grader));
            });
        }
        if ($set = $request->query('set')) {
            $query->whereHas('vaultItem.card.cardSet', fn ($q) => $q->where('slug', $set));
        }
        if ($text = trim((string) $request->query('q'))) {
            $query->where(function ($w) use ($text) {
                $w->whereHas('vaultItem.card', fn ($c) => $c->search($text))
                    ->orWhereHas('seller', fn ($s) => $s->where('name', 'like', '%'.addcslashes($text, '%_\\').'%'));
            });
        }
        if ($max = (float) $request->query('max')) {
            $query->where('price', '<=', $max);
        }

        match ((string) $request->query('sort', 'newest')) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            default => $query->latest()->latest('id'),
        };

        return $query->paginate(9)->withQueryString();
    }

    /** Open offers on my listings */
    protected function incoming(User $me): Collection
    {
        return Offer::open()->with(['listing.vaultItem.card.cardSet', 'buyer', 'tradeItem.card.cardSet'])
            ->whereHas('listing', fn ($q) => $q->where('seller_id', $me->id)->where('status', 'active'))
            ->latest()->get();
    }

    /** My offers that are still waiting for an answer */
    protected function outgoing(User $me): Collection
    {
        return Offer::open()->with(['listing.vaultItem.card.cardSet', 'listing.seller', 'tradeItem.card.cardSet'])
            ->where('buyer_id', $me->id)->latest()->get();
    }

    protected function offerHistory(User $me): Collection
    {
        return Offer::with(['listing.vaultItem.card.cardSet', 'listing.seller', 'buyer'])
            ->where(function ($q) use ($me) {
                $q->where('buyer_id', $me->id)->orWhereHas('listing', fn ($l) => $l->where('seller_id', $me->id));
            })
            ->where(fn ($q) => $q->where('status', '!=', 'pending')->orWhere('expires_at', '<=', now()))
            ->latest('updated_at')->take(10)->get();
    }

    /** Wishlist with the listings that match each wish right now */
    protected function wishlist(User $me): Collection
    {
        $wishes = $me->wishlistItems()->with('card.cardSet')->latest()->get();
        $listings = Listing::active()->with($this->with())->where('seller_id', '!=', $me->id)
            ->whereHas('vaultItem', fn ($q) => $q->whereIn('card_id', $wishes->pluck('card_id')))
            ->orderBy('price')->get();

        return $wishes->each(fn ($wish) => $wish->setRelation('matches', $listings->filter(
            fn ($l) => $l->vaultItem->card_id === $wish->card_id
                && (! $wish->grade_key || $l->vaultItem->grade_key === $wish->grade_key)
                && (! $wish->max_price || $l->price <= $wish->max_price)
        )->values()));
    }

    protected function mine(User $me): Collection
    {
        return Listing::active()->with('vaultItem.card.cardSet')
            ->withCount(['offers as open_offers' => fn ($q) => $q->open()])
            ->where('seller_id', $me->id)->latest()->get();
    }

    /** Finished sales where I was the seller or the buyer */
    protected function closed(User $me, string $column): Collection
    {
        return Listing::with(['vaultItem.card.cardSet', 'buyer', 'seller'])
            ->where($column, $me->id)->where('status', 'sold')->latest('sold_at')->take(10)->get();
    }

    /** Price comparison + recent sales for the selected listing (right rail). */
    protected function priceCheck(Listing $listing): array
    {
        $item = $listing->vaultItem;
        $key = $item->grade_key;

        $sales = Sale::where('card_id', $item->card_id)
            ->where('grade_key', $key)
            ->where('sold_at', '>=', now()->subDays(90))
            ->latest('sold_at')
            ->get();

        $prices = $sales->pluck('price')->push($listing->price);
        $low = (float) $prices->min();
        $high = (float) $prices->max();

        return [
            'listing' => $listing,
            'item' => $item,
            'key' => $key,
            'count' => $sales->count(),
            'low' => $low,
            'high' => $high,
            'avg' => $sales->count() ? $sales->avg('price') : $listing->price,
            'position' => $high > $low ? ($listing->price - $low) / ($high - $low) * 100 : 50,
            'sources' => $sales->groupBy('source')->map(fn ($g) => $g->avg('price'))->sort(),
            'recent' => $sales->take(4),
            'history' => array_column(Pricing::history($item->card_id, $key, 13), 'price'),
        ];
    }
}
