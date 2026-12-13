<?php

namespace App\Support;

use Filament\Support\Colors\Color;

class BridgePalette
{
    /**
     * Ink, the Bridge primary colour. Shade 600 fills buttons and shade 500 is their hover.
     *
     * @var array<int, string>
     */
    public const INK = [
        50  => '#fafafa',
        100 => '#f4f4f5',
        200 => '#e4e4e7',
        300 => '#d4d4d8',
        400 => '#a1a1aa',
        500 => '#3f3f46',
        600 => '#27272a',
        700 => '#18181b',
        800 => '#18181b',
        900 => '#09090b',
        950 => '#09090b',
    ];

    public const LIGHT_LOGO = 'images/bridge-mark.svg';

    public const DARK_LOGO = 'images/bridge-mark-dark.svg';

    public const FAVICON = 'images/bridge-mark.svg';

    public const LOGO_HEIGHT = '2.5rem';

    /**
     * The colour palettes every panel starts from.
     *
     * @return array<string, array<int, string>>
     */
    public static function colors(): array
    {
        return [
            'primary' => self::INK,
            'gray'    => Color::Zinc,
            'danger'  => Color::Red,
            'info'    => Color::Blue,
            'success' => Color::Emerald,
            'warning' => Color::Orange,
        ];
    }

    /**
     * The same palettes as hex seeds, keyed by their brand settings field.
     *
     * @return array{primary_color: string, gray_color: string, danger_color: string, info_color: string, success_color: string, warning_color: string}
     */
    public static function brandColorDefaults(): array
    {
        $defaults = [];

        foreach (self::colors() as $name => $palette) {
            $defaults[$name.'_color'] = Color::convertToHex($palette[600]);
        }

        return $defaults;
    }
}
