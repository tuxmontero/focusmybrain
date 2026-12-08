<?php

namespace App\Focus;

final class Palette
{
    /**
     * Tintes pastel y color de tinta del demo de referencia (Google Keep).
     *
     * @var array<string, array{name: string, tint: string, ink: string, hex: string}>
     */
    public const COLORS = [
        '1' => ['name' => 'Amarillo', 'tint' => '#fff8b8', 'ink' => '#635d19', 'hex' => '#f9d849'],
        '2' => ['name' => 'Verde', 'tint' => '#e2f6d3', 'ink' => '#345920', 'hex' => '#8bc34a'],
        '3' => ['name' => 'Turquesa', 'tint' => '#b4ddd3', 'ink' => '#16504b', 'hex' => '#4db6ac'],
        '4' => ['name' => 'Azul', 'tint' => '#d4e4ed', 'ink' => '#2d555e', 'hex' => '#64b5f6'],
        '5' => ['name' => 'Morado', 'tint' => '#d3bfdb', 'ink' => '#472e5b', 'hex' => '#b39ddb'],
        '6' => ['name' => 'Rosa', 'tint' => '#f6e2dd', 'ink' => '#6c394f', 'hex' => '#f48fb1'],
    ];

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::COLORS)
            ->map(fn (array $color, string $key): string => __('admin.colors.'.$key))
            ->all();
    }

    public static function normalize(mixed $key): ?string
    {
        if ($key === null || $key === '') {
            return null;
        }

        $key = (string) $key;

        if (array_key_exists($key, self::COLORS)) {
            return $key;
        }

        if (is_numeric($key)) {
            $numeric = ((int) $key) % 6;

            if ($numeric === 0) {
                $numeric = 6;
            }

            return (string) $numeric;
        }

        return null;
    }

    public static function name(?string $key): string
    {
        $key = self::normalize($key);

        return $key === null ? __('admin.colors.neutral') : __('admin.colors.'.$key);
    }

    public static function tint(?string $key): string
    {
        $key = self::normalize($key);

        return $key === null ? '#e8eaed' : self::COLORS[$key]['tint'];
    }

    public static function ink(?string $key): string
    {
        $key = self::normalize($key);

        return $key === null ? '#3c4043' : self::COLORS[$key]['ink'];
    }

    public static function hex(?string $key): string
    {
        $key = self::normalize($key);

        return $key === null ? '#9aa0a6' : self::COLORS[$key]['hex'];
    }

    public static function filamentColor(?string $key): string
    {
        return match (self::normalize($key)) {
            '1' => 'warning',
            '2' => 'success',
            '3' => 'info',
            '4' => 'primary',
            '5' => 'purple',
            '6' => 'pink',
            default => 'gray',
        };
    }
}
