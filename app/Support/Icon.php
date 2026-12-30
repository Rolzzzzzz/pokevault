<?php

namespace App\Support;

/**
 * Inlines a Lucide icon from public/icons/svg so it can be colored with CSS (currentColor).
 */
class Icon
{
    protected static array $cache = [];

    public static function svg(string $name, string $class = 'i'): string
    {
        if (! array_key_exists($name, static::$cache)) {
            $path = public_path('icons/svg/icon-'.$name.'.svg');
            static::$cache[$name] = is_file($path) ? trim(file_get_contents($path)) : '';
        }

        $svg = static::$cache[$name];
        if ($svg === '') {
            return '';
        }

        return preg_replace('/^<svg /', '<svg class="'.e($class).'" aria-hidden="true" focusable="false" ', $svg, 1);
    }
}
