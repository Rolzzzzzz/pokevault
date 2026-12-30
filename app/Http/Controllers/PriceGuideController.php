<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Models\CardSet;
use App\Models\Listing;
use App\Models\Sale;
use App\Services\Pricing;
use App\Support\Chart;
use App\Support\Grading;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class PriceGuideController extends Controller
{
    public const SORTS = ['price_desc' => 'Price: high to low', 'price_asc' => 'Price: low to high', 'change' => 'Biggest gainers', 'name' => 'Name A to Z'];

    /** Public price guide: every card in the catalog with its current prices */
    public function index(Request $request)
    {
        $query = Card::with('cardSet')
            ->withCount(['activeListings as listed'])
            ->when($request->query('set'), fn ($q, $set) => $q->whereHas('cardSet', fn ($s) => $s->where('slug', $set)))
            ->when($request->query('rarity'), fn ($q, $rarity) => $q->where('rarity', $rarity))
            ->when($request->query('type'), fn ($q, $type) => $q->where('type', $type));
        if ($text = trim((string) $request->query('q'))) {
            $query->search($text);
        }

        $cards = $query->get();
        Pricing::prime($cards->pluck('id'));

        // The headline price is the most valuable grade we track for the card
        $rows = $cards->map(function (Card $card) {
            $grades = Pricing::grades($card->id);
            $key = array_key_first($grades);

            return (object) [
                'card' => $card,
                'key' => $key,
                'top' => $key ? $grades[$key] : null,
                'raw' => $grades['RAW'] ?? null,
                'change' => $key ? Pricing::change($card->id, $key) : null,
                'listed' => $card->listed,
            ];
        });

        $sort = array_key_exists((string) $request->query('sort'), static::SORTS) ? $request->query('sort') : 'price_desc';
        $rows = match ($sort) {
            'price_asc' => $rows->sortBy(fn ($r) => $r->top ?? INF),
            'change' => $rows->sortByDesc(fn ($r) => $r->change ?? -INF),
            'name' => $rows->sortBy(fn ($r) => $r->card->name),
            default => $rows->sortByDesc(fn ($r) => $r->top ?? -1),
        };

        $page = LengthAwarePaginator::resolveCurrentPage();

        return view('prices.index', [
            'rows' => new LengthAwarePaginator($rows->values()->forPage($page, 20), $rows->count(), 20, $page,
                ['path' => $request->url(), 'query' => $request->query()]),
            'sort' => $sort,
            'sets' => CardSet::has('cards')->orderBy('name')->get(),
            'rarities' => Card::whereNotNull('rarity')->distinct()->orderBy('rarity')->pluck('rarity'),
            'types' => Card::whereNotNull('type')->distinct()->orderBy('type')->pluck('type'),
            'updated' => Pricing::lastUpdated(),
        ]);
    }

    /** One card: price per grade, history, recent sales and who is selling it */
    public function show(Request $request, Card $card)
    {
        $card->load('cardSet');
        $grades = Pricing::grades($card->id);
        $key = (string) $request->query('grade');
        if (! isset($grades[$key])) {
            $key = array_key_first($grades);
        }

        $history = $key ? Pricing::history($card->id, $key) : [];
        $sales = $key ? Sale::where('card_id', $card->id)->where('grade_key', $key)->latest('sold_at')->take(8)->get() : collect();
        [$grader, $grade] = Grading::split($key);

        return view('prices.show', [
            'card' => $card,
            'grades' => $grades,
            'key' => $key,
            'grader' => $grader,
            'grade' => $grade,
            'values' => array_column($history, 'price'),
            'labels' => $history ? Chart::labels(array_column($history, 'date'), 7) : [],
            'sales' => $sales,
            'listings' => Listing::active()->with(['vaultItem.card.cardSet', 'seller'])
                ->whereHas('vaultItem', fn ($q) => $q->where('card_id', $card->id))->orderBy('price')->get(),
            'owned' => $request->user()?->vaultItems()->where('card_id', $card->id)->get() ?? collect(),
            'wished' => (bool) $request->user()?->wishlistItems()->where('card_id', $card->id)->exists(),
            'related' => Card::with('cardSet')->where('id', '!=', $card->id)
                ->where(fn ($q) => $q->where('name', $card->name)->orWhere('type', $card->type))
                ->orderByRaw('name = ? desc', [$card->name])->orderBy('number')->take(6)->get(),
        ]);
    }
}
