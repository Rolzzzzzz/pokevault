<?php

namespace App\Support;

class Catalog
{
    /** key => [label, short code shown in card meta] */
    public const RARITIES = [
        'common' => ['Common', ''],
        'uncommon' => ['Uncommon', ''],
        'rare' => ['Rare', ''],
        'holo' => ['Holo Rare', ''],
        'double' => ['Double Rare', 'RR'],
        'ultra' => ['Ultra Rare', 'UR'],
        'ir' => ['Illustration Rare', 'IR'],
        'sir' => ['Special Illustration Rare', 'SIR'],
        'secret' => ['Secret Rare', 'SR'],
        'classic' => ['Classic', ''],
    ];

    /** TCG type => element icon file */
    public const TYPES = [
        'Fire' => 'fire', 'Water' => 'water', 'Lightning' => 'electric', 'Grass' => 'grass',
        'Psychic' => 'crystal', 'Darkness' => 'shadow', 'Fighting' => 'earth', 'Metal' => 'crystal',
        'Dragon' => 'fire', 'Colorless' => 'air',
    ];

    public const LANGUAGES = ['English', 'Japanese', 'Korean', 'Chinese', 'Indonesian'];

    public const FINISHES = ['Holo', 'Reverse holo', 'First edition', 'Promo', 'Error card'];

    public const SOURCES = ['PokéVault Market', 'CardHarbor', 'Slabline Auctions'];

    public static function rarityLabel(?string $key): ?string
    {
        return $key ? (static::RARITIES[$key][0] ?? ucfirst($key)) : null;
    }

    public static function rarityShort(?string $key): string
    {
        return $key ? (static::RARITIES[$key][1] ?? '') : '';
    }

    public static function element(?string $type): ?string
    {
        return $type ? (static::TYPES[$type] ?? null) : null;
    }
}
