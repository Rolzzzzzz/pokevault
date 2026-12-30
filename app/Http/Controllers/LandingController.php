<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Models\Sale;
use App\Services\Pricing;
use App\Support\Chart;

class LandingController extends Controller
{
    /** Page 1: public landing page */
    public function __invoke()
    {
        // Market ticker: most valuable card + grade pairs
        $top = Pricing::top(8);
        $cards = Card::with('cardSet')->whereIn('id', array_column($top, 'card_id'))->get()->keyBy('id');
        $ticker = collect($top)
            ->map(fn ($row) => $row + ['card' => $cards[$row['card_id']] ?? null])
            ->filter(fn ($row) => $row['card'] !== null)
            ->values();

        // Market index: the 12 most valuable pairs added together, week by week
        $index = [];
        $dates = [];
        $pairs = Pricing::top(12);
        for ($week = 52; $week >= 0 && $pairs; $week--) {
            $date = now()->startOfDay()->subWeeks($week);
            $dates[] = $date;
            $index[] = array_sum(array_map(fn ($p) => Pricing::priceAt(Pricing::series($p['card_id'], $p['grade_key']), $date), $pairs));
        }
        $indexChange = count($index) > 1 && $index[0] > 0 ? (end($index) - $index[0]) / $index[0] * 100 : 0;

        $lead = $ticker->first();
        $leadHistory = $lead ? array_column(Pricing::history($lead['card_id'], $lead['grade_key'], 26), 'price') : [];

        return view('landing', [
            'ticker' => $ticker,
            'index' => $index,
            'indexLabels' => Chart::labels($dates, 6),
            'indexChange' => $indexChange,
            'lead' => $lead,
            'leadHistory' => $leadHistory,
            'recentSales' => Sale::with('card.cardSet')->where('grade_key', '!=', 'RAW')->latest('sold_at')->take(6)->get(),
            'cardCount' => Card::count(),
            'salesWeek' => Sale::where('sold_at', '>=', now()->subDays(7))->count(),
        ]);
    }
}
