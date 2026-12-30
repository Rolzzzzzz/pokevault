<?php

namespace App\Services;

use App\Models\PricePoint;
use App\Models\Sale;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Market prices per card + grade key ("PSA 10", "RAW").
 * Prices are read per card and kept for the rest of the request.
 */
class Pricing
{
    /** @var array<int, array<string, array<int, array{date: CarbonInterface, price: float}>>> */
    protected static array $series = [];

    /** Load the price history of several cards with one query (avoids N+1). */
    public static function prime(iterable $cardIds): void
    {
        $missing = collect($cardIds)->map(fn ($id) => (int) $id)->unique()
            ->reject(fn ($id) => isset(static::$series[$id]))->values();
        if ($missing->isEmpty()) {
            return;
        }

        foreach ($missing as $id) {
            static::$series[$id] = [];
        }

        $dates = [];
        $rows = DB::table('price_points')->whereIn('card_id', $missing)->orderBy('recorded_on')
            ->get(['card_id', 'grade_key', 'price', 'recorded_on']);
        foreach ($rows as $row) {
            $day = substr((string) $row->recorded_on, 0, 10);
            $dates[$day] ??= CarbonImmutable::parse($day);
            static::$series[(int) $row->card_id][$row->grade_key][] = ['date' => $dates[$day], 'price' => (float) $row->price];
        }
    }

    public static function forget(): void
    {
        static::$series = [];
    }

    public static function series(int $cardId, string $key): array
    {
        static::prime([$cardId]);

        return static::$series[$cardId][$key] ?? [];
    }

    /** Current price of every grade we track for a card: ["PSA 10" => 1280.0, ...], highest first. */
    public static function grades(int $cardId): array
    {
        static::prime([$cardId]);
        $prices = array_map(fn ($s) => $s[count($s) - 1]['price'], static::$series[$cardId]);
        arsort($prices);

        return $prices;
    }

    public static function value(int $cardId, string $key): ?float
    {
        $s = static::series($cardId, $key);

        return $s ? $s[count($s) - 1]['price'] : null;
    }

    public static function monthAgo(int $cardId, string $key): ?float
    {
        $s = static::series($cardId, $key);

        return $s ? static::priceAt($s, now()->subDays(30)) : null;
    }

    public static function change(int $cardId, string $key): ?float
    {
        $now = static::value($cardId, $key);
        $then = static::monthAgo($cardId, $key);

        return ($now !== null && $then) ? ($now - $then) / $then * 100 : null;
    }

    /** Last $weeks weekly points. */
    public static function history(int $cardId, string $key, int $weeks = 53): array
    {
        return array_slice(static::series($cardId, $key), -$weeks);
    }

    /** Price on a given date: the last point recorded on or before it. */
    public static function priceAt(array $series, CarbonInterface $date): ?float
    {
        if (! $series) {
            return null;
        }
        $price = $series[0]['price'];
        foreach ($series as $p) {
            if ($p['date']->greaterThan($date)) {
                break;
            }
            $price = $p['price'];
        }

        return $price;
    }

    /**
     * Price on each date for a chart, drawn as a straight line between two recorded points.
     * Dates must go from old to new. Empty when the card has no prices.
     */
    public static function along(array $series, array $dates): array
    {
        if (! $series) {
            return [];
        }

        $out = [];
        $n = 0;
        $last = count($series) - 1;
        foreach ($dates as $date) {
            while ($n < $last && $series[$n + 1]['date']->lessThanOrEqualTo($date)) {
                $n++;
            }
            $price = $series[$n]['price'];
            if ($n < $last && $series[$n]['date']->lessThan($date)) {
                $from = $series[$n]['date']->getTimestamp();
                $to = $series[$n + 1]['date']->getTimestamp();
                $price += ($series[$n + 1]['price'] - $price) * ($date->getTimestamp() - $from) / ($to - $from);
            }
            $out[] = $price;
        }

        return $out;
    }

    public static function lastUpdated(): ?CarbonInterface
    {
        $last = DB::table('price_points')->max('recorded_on');

        return $last ? CarbonImmutable::parse($last) : null;
    }

    /** Most valuable card + grade pairs, for the landing page. */
    public static function top(int $limit = 8): array
    {
        $latest = DB::table('price_points')->select('card_id', 'grade_key', DB::raw('MAX(recorded_on) as last_day'))
            ->groupBy('card_id', 'grade_key');

        $pairs = DB::table('price_points as p')
            ->joinSub($latest, 'l', fn ($join) => $join->on('l.card_id', '=', 'p.card_id')
                ->on('l.grade_key', '=', 'p.grade_key')->on('l.last_day', '=', 'p.recorded_on'))
            ->orderByDesc('p.price')->limit($limit)->get(['p.card_id', 'p.grade_key', 'p.price']);

        static::prime($pairs->pluck('card_id'));

        return $pairs->map(fn ($p) => [
            'card_id' => (int) $p->card_id,
            'grade_key' => $p->grade_key,
            'price' => (float) $p->price,
            'change' => static::change((int) $p->card_id, $p->grade_key) ?? 0.0,
        ])->all();
    }

    /**
     * Feed a completed sale into the price guide. The market price becomes the average
     * of the last five sales. One point is kept per week, so this week's point is updated.
     */
    public static function recordSale(int $cardId, string $key): void
    {
        $average = Sale::where('card_id', $cardId)->where('grade_key', $key)->latest('sold_at')->take(5)->pluck('price')->avg();
        if (! $average) {
            return;
        }

        $latest = PricePoint::where('card_id', $cardId)->where('grade_key', $key)->latest('recorded_on')->first();
        if ($latest && $latest->recorded_on->greaterThan(now()->subDays(7))) {
            $latest->update(['price' => round($average, 2)]);
        } else {
            PricePoint::create([
                'card_id' => $cardId,
                'grade_key' => $key,
                'price' => round($average, 2),
                'recorded_on' => now()->toDateString(),
            ]);
        }

        unset(static::$series[$cardId]);
    }
}
