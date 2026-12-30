<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Builds the SVG paths for the gold area charts (no JS chart library needed).
 */
class Chart
{
    public const WIDTH = 1000;

    public static function make(array $values, int $height = 220, ?float $ref = null): array
    {
        $values = array_values(array_map('floatval', $values));
        if (count($values) === 0) {
            $values = [0, 0];
        }
        if (count($values) === 1) {
            $values[] = $values[0];
        }

        $n = count($values);
        $positive = min($values) >= 0;
        $lo = min($values);
        $hi = max($values);
        if ($ref !== null) {
            $lo = min($lo, $ref);
            $hi = max($hi, $ref);
        }
        if ($hi - $lo < 0.01) {
            $hi += $hi == 0.0 ? 100 : 1; // an empty vault gets a plain $0 to $100 scale
            $lo -= 1;
        }
        $pad = ($hi - $lo) * 0.12;
        $lo -= $pad;
        $hi += $pad;
        if ($positive && $lo < 0) {
            $lo = -$hi * 0.005 / 0.995; // puts $0 on the lowest grid line instead of a negative amount
        }

        $w = static::WIDTH;
        $pts = [];
        foreach ($values as $i => $v) {
            $pts[] = [$i * $w / ($n - 1), $height - ($v - $lo) / ($hi - $lo) * $height];
        }

        $line = static::smooth($pts);
        $area = $line.sprintf('L%F %FL0 %FZ', $w, $height, $height);
        $last = end($pts);

        return [
            'line' => $line,
            'area' => $area,
            'ticks' => array_map(fn ($t) => round($hi - ($hi - $lo) * $t, 2) + 0.0, [0.02, 0.35, 0.68, 0.995]),
            'grid' => array_map(fn ($t) => round($height * $t, 1), [0.02, 0.35, 0.68, 0.995]),
            'refY' => $ref !== null ? round($height - ($ref - $lo) / ($hi - $lo) * $height, 1) : null,
            'dotX' => round($last[0] / $w, 4),
            'dotY' => round($last[1], 1),
            'width' => $w,
            'height' => $height,
        ];
    }

    /** Smooth line through every point that never dips below or rises above its neighbours (monotone cubic). */
    protected static function smooth(array $pts): string
    {
        $n = count($pts);
        $slope = [];
        for ($i = 0; $i < $n - 1; $i++) {
            $slope[] = ($pts[$i + 1][1] - $pts[$i][1]) / ($pts[$i + 1][0] - $pts[$i][0]);
        }
        $tangent = [$slope[0]];
        for ($i = 1; $i < $n - 1; $i++) {
            [$a, $b] = [$slope[$i - 1], $slope[$i]];
            $tangent[] = $a * $b > 0 ? 2 * $a * $b / ($a + $b) : 0.0;
        }
        $tangent[] = $slope[$n - 2];

        $d = sprintf('M%.1F %.1F', $pts[0][0], $pts[0][1]);
        for ($i = 0; $i < $n - 1; $i++) {
            [[$x1, $y1], [$x2, $y2]] = [$pts[$i], $pts[$i + 1]];
            $third = ($x2 - $x1) / 3;
            $d .= sprintf('C%.1F %.1F %.1F %.1F %.1F %.1F', $x1 + $third, $y1 + $tangent[$i] * $third,
                $x2 - $third, $y2 - $tangent[$i + 1] * $third, $x2, $y2);
        }

        return $d;
    }

    /** Pick evenly spaced axis labels from a list of dates. */
    public static function labels(array $dates, int $count = 7, string $format = 'M'): array
    {
        $n = count($dates);
        if ($n === 0) {
            return [];
        }
        $count = max(2, min($count, $n));
        $out = [];
        for ($i = 0; $i < $count; $i++) {
            $d = $dates[(int) round($i * ($n - 1) / ($count - 1))];
            $out[] = $d instanceof CarbonInterface ? $d->format($format) : (string) $d;
        }

        return $out;
    }
}
