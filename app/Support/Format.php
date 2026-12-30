<?php

namespace App\Support;

class Format
{
    public static function money(?float $value, int $decimals = 2): string
    {
        $value = (float) $value;
        $sign = $value < 0 ? '-' : '';

        return $sign.'$'.number_format(abs($value), $decimals);
    }

    /** "$38.4k" for chart axes, with $extra more decimals */
    public static function short(?float $value, int $extra = 0): string
    {
        $value = (float) $value;
        if (abs($value) >= 1000) {
            return '$'.rtrim(rtrim(number_format($value / 1000, 1 + $extra, '.', ''), '0'), '.').'k';
        }

        return '$'.number_format($value, $extra ? 2 : 0);
    }

    /** Axis labels: adds decimals until amounts that are close together no longer read the same. */
    public static function ticks(array $values): array
    {
        foreach ([0, 1, 2] as $extra) {
            $labels = array_map(fn ($value) => static::short($value, $extra), $values);
            if (count(array_unique($labels)) === count($labels)) {
                break;
            }
        }

        return $labels;
    }

    public static function signedMoney(?float $value): string
    {
        return ($value >= 0 ? '+' : '-').'$'.number_format(abs((float) $value), 2);
    }
}
