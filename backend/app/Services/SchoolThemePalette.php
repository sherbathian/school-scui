<?php

namespace App\Services;

final class SchoolThemePalette
{
    private const PRESETS = [
        'navy-red' => ['#0B1F3A', '#B91C1C', '#D97706'],
        'green-amber' => ['#174638', '#A64C00', '#E9A21A'],
        'blue-orange' => ['#2448A0', '#C2410C', '#0F766E'],
    ];

    private const VARIABLES = [
        'efa' => [
            'navy' => [0, 100], 'navy-light' => [0, 85], 'navy-dark' => [0, 85, 'black'],
            'navy-950' => [0, 65, 'black'], 'crimson' => [1, 100], 'crimson-hover' => [1, 85, 'black'],
            'gold' => [2, 100], 'gold-light' => [2, 70],
        ],
        'ifs' => [
            'primary' => [0, 100], 'primary-light' => [0, 80], 'primary-dark' => [0, 75, 'black'],
            'primary-50' => [0, 8], 'accent' => [1, 100], 'accent-dark' => [1, 80, 'black'],
            'accent-light' => [2, 100], 'accent-50' => [2, 10],
        ],
        'mehria-quality' => [
            'royal-50' => [0, 5], 'royal-100' => [0, 10], 'royal-200' => [0, 20],
            'royal-300' => [0, 35], 'royal-400' => [0, 55], 'royal-500' => [0, 80],
            'royal-600' => [0, 90], 'royal-700' => [0, 100], 'royal-800' => [0, 85, 'black'],
            'royal-900' => [0, 65, 'black'], 'vibrant-50' => [1, 5], 'vibrant-100' => [1, 10],
            'vibrant-300' => [1, 35], 'vibrant-400' => [1, 70], 'vibrant-500' => [1, 100],
            'vibrant-600' => [1, 90, 'black'], 'vibrant-700' => [1, 75, 'black'],
            'vibrant-900' => [1, 55, 'black'], 'tealbrand-50' => [2, 5], 'tealbrand-100' => [2, 10],
            'tealbrand-200' => [2, 20], 'tealbrand-300' => [2, 35], 'tealbrand-400' => [2, 55],
            'tealbrand-500' => [2, 80], 'tealbrand-600' => [2, 100], 'tealbrand-700' => [2, 85, 'black'],
            'tealbrand-900' => [2, 60, 'black'],
        ],
    ];

    public static function preset(mixed $scheme): array
    {
        return is_string($scheme) ? (self::PRESETS[$scheme] ?? []) : [];
    }

    public static function variables(string $theme, mixed $scheme): array
    {
        if (($colors = self::preset($scheme)) === [] || ! isset(self::VARIABLES[$theme])) {
            return [];
        }

        $variables = [];
        foreach (self::VARIABLES[$theme] as $name => $shade) {
            [$index, $percent] = $shade;
            $color = $colors[$index];
            $base = $shade[2] ?? 'white';
            $variables[$name] = $percent === 100 ? $color : "color-mix(in srgb, $color $percent%, $base)";
        }

        return $variables;
    }
}
