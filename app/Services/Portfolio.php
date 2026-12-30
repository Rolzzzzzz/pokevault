<?php

namespace App\Services;

use App\Support\Chart;
use Illuminate\Support\Collection;

/**
 * Totals and value-over-time for a set of vault items.
 */
class Portfolio
{
    /** $past holds the cards that were sold or traded away. They count in the chart, not in today's totals. */
    public static function summary(Collection $items, int $weeks = 53, ?Collection $past = null): array
    {
        $held = $items->toBase()->concat($past ?? []);
        Pricing::prime($held->pluck('card_id'));

        $value = $items->sum(fn ($i) => $i->market_value);
        $cost = $items->sum(fn ($i) => $i->cost);
        $monthAgo = $held->filter(fn ($i) => $i->ownedOn(now()->subDays(30)))
            ->sum(fn ($i) => Pricing::priceAt($i->priceSeries(), now()->subDays(30)) ?? (float) $i->purchase_price);
        $graded = $items->filter(fn ($i) => $i->isGraded())->count();

        // One point per day, or per week on the one year chart
        $dates = [];
        for ($day = ($weeks - 1) * 7; $day >= 0; $day -= $weeks > 20 ? 7 : 1) {
            $dates[] = now()->startOfDay()->subDays($day);
        }

        // A card only counts while it was in the vault, so buying or selling one never changes the past
        $values = array_fill(0, count($dates), 0.0);
        foreach ($held as $item) {
            $prices = Pricing::along($item->priceSeries(), $dates);
            foreach ($dates as $n => $date) {
                if ($item->ownedOn($date)) {
                    $values[$n] += $prices[$n] ?? (float) $item->purchase_price;
                }
            }
        }
        $values = array_map(fn ($v) => round($v, 2), $values);

        $top = $items->filter(fn ($i) => $i->change != 0)->sortByDesc(fn ($i) => $i->change)->first();

        return [
            'value' => $value,
            'cost' => $cost,
            'profit' => $value - $cost,
            'profitPct' => $cost > 0 ? ($value - $cost) / $cost * 100 : 0,
            'monthChange' => $value - $monthAgo,
            'monthChangePct' => $monthAgo > 0 ? ($value - $monthAgo) / $monthAgo * 100 : 0,
            'count' => $items->count(),
            'graded' => $graded,
            'raw' => $items->count() - $graded,
            'top' => $top,
            'values' => $values,
            'labels' => Chart::labels($dates, $weeks > 20 ? 7 : 5, $weeks > 20 ? 'M' : 'M j'),
        ];
    }
}
