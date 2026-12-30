<?php

namespace App\Support;

class Grading
{
    public const GRADERS = ['PSA', 'BGS', 'CGC'];

    public const GRADES = ['10', '9.5', '9', '8.5', '8', '7.5', '7', '6', '5', '4', '3', '2', '1'];

    public const CONDITIONS = ['NM' => 'Near Mint', 'LP' => 'Lightly Played', 'MP' => 'Moderately Played', 'HP' => 'Heavily Played', 'DMG' => 'Damaged'];

    protected const LABELS = [
        'PSA' => ['10' => 'Gem Mint', '9' => 'Mint', '8' => 'NM-MT', '7' => 'Near Mint', '6' => 'EX-MT', '5' => 'Excellent', '4' => 'VG-EX', '3' => 'Very Good', '2' => 'Good', '1' => 'Poor'],
        'BGS' => ['10' => 'Pristine', '9.5' => 'Gem Mint', '9' => 'Mint', '8.5' => 'NM-MT+', '8' => 'NM-MT', '7.5' => 'Near Mint+', '7' => 'Near Mint', '6' => 'EX-MT', '5' => 'Excellent'],
        'CGC' => ['10' => 'Pristine', '9.5' => 'Gem Mint', '9' => 'Mint', '8.5' => 'NM/Mint+', '8' => 'NM/Mint', '7.5' => 'Near Mint+', '7' => 'Near Mint', '6' => 'Fine', '5' => 'Very Good'],
    ];

    /** 10.0 -> "10", 9.5 -> "9.5" */
    public static function fmt($grade): string
    {
        if ($grade === null || $grade === '') {
            return '';
        }

        return rtrim(rtrim(number_format((float) $grade, 1, '.', ''), '0'), '.');
    }

    public static function label(?string $grader, $grade): ?string
    {
        if (! $grader || $grade === null || $grade === '') {
            return null;
        }
        $g = static::fmt($grade);

        return static::LABELS[$grader][$g] ?? 'Grade '.$g;
    }

    /** "PSA 10" or "RAW" */
    public static function key(?string $grader, $grade): string
    {
        return $grader ? $grader.' '.static::fmt($grade) : 'RAW';
    }

    /** "PSA 10" -> ["PSA", 10.0], "RAW" -> [null, null] */
    public static function split(?string $key): array
    {
        if (! $key || strtoupper($key) === 'RAW') {
            return [null, null];
        }
        $parts = explode(' ', trim($key), 2);

        return [$parts[0], isset($parts[1]) ? (float) $parts[1] : null];
    }

    /** Grade keys offered in wishlist / filter selects */
    public static function keys(): array
    {
        return ['PSA 10', 'PSA 9', 'BGS 10', 'BGS 9.5', 'CGC 10', 'CGC 9.5', 'CGC 9', 'RAW'];
    }
}
