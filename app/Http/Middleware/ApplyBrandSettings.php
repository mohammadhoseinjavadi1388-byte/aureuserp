<?php

namespace App\Http\Middleware;

use App\Support\BrandPalette;
use Closure;
use Filament\Facades\Filament;
use Filament\Support\Colors\Color;
use Filament\Support\Colors\ColorManager;
use Filament\Support\Facades\FilamentColor;
use Filament\Support\Facades\FilamentView;
use Filament\Support\View\Components\ButtonComponent;
use Filament\View\PanelsRenderHook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Throwable;
use Webkul\Support\Settings\BrandSettings;

class ApplyBrandSettings
{
    public function handle(Request $request, Closure $next): Response
    {
        $panel = Filament::getCurrentPanel();

        if ($panel === null) {
            return $next($request);
        }

        try {
            $brand = settings(BrandSettings::class);

            $panelDefaultColors = array_merge(
                ColorManager::DEFAULT_COLORS,
                $panel->getColors(),
            );

            $colorKeys = ['primary', 'success', 'danger', 'warning', 'info'];

            $brandColors = [];

            foreach ($colorKeys as $colorKey) {
                $brandValue = $brand->{$colorKey.'_color'};

                if (empty($brandValue)) {
                    continue;
                }

                $default = $panelDefaultColors[$colorKey][600] ?? null;

                if ($default !== null && $this->isSameColor($brandValue, $default)) {
                    continue;
                }

                $brandColors[$colorKey] = $this->paletteFromHex($brandValue);
            }

            $primaryIsSet = ! empty($brand->primary_color);

            $graySeed = ! empty($brand->gray_color)
                ? $brand->gray_color
                : ($primaryIsSet ? ($panelDefaultColors['gray'][600] ?? null) : null);

            if ($graySeed !== null) {
                $grayDefault = $panelDefaultColors['gray'][600] ?? null;

                $tintHue = $primaryIsSet ? BrandPalette::hueOf($brand->primary_color) : null;

                if ($tintHue !== null || ($grayDefault !== null && ! $this->isSameColor($graySeed, $grayDefault))) {
                    $brandColors['gray'] = BrandPalette::fromHex($graySeed, $tintHue);
                }
            }

            if ($brandColors !== []) {
                FilamentColor::register($brandColors);
            }

            if (isset($brandColors['primary'])) {
                $this->restoreDarkPrimaryButton($brandColors['primary']);
            }

            if (! empty($brand->light_logo)) {
                $panel->brandLogo($this->assetUrl($brand->light_logo));
            }

            if (! empty($brand->dark_logo)) {
                $panel->darkModeBrandLogo($this->assetUrl($brand->dark_logo));
            }

            if (! empty($brand->favicon)) {
                $panel->favicon($this->assetUrl($brand->favicon));
            }

            if (! empty($brand->logo_height)) {
                $panel->brandLogoHeight($brand->logo_height);
            }
        } catch (Throwable) {
        }

        return $next($request);
    }

    /**
     * The Bridge theme fills the dark-mode primary button with shade 100, which only suits ink.
     * A brand colour gets the shades Filament computes for it, the same ones the branding page previews.
     * The hook goes on the view manager because the panel has already booted its own hooks by now,
     * and the shades are worked out while rendering so the colour manager is not resolved early.
     *
     * @param  array<int, string>  $palette
     */
    protected function restoreDarkPrimaryButton(array $palette): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            function () use ($palette): string {
                $map = app(ButtonComponent::class)->getColorMap($palette);

                $shade = fn (int $shade): string => $shade === 0 ? 'oklch(1 0 0)' : "var(--primary-{$shade})";

                $declarations = implode(';', [
                    '--dark-bg:'.$shade($map['dark:bg']),
                    '--dark-text:'.$shade($map['dark:text']),
                    '--dark-hover-bg:'.$shade($map['dark:hover:bg']),
                    '--dark-hover-text:'.$shade($map['dark:hover:text']),
                ]);

                return '<style>.dark .fi-btn.fi-color-primary:not(.fi-outlined){'.$declarations.'}</style>';
            },
        );
    }

    protected function assetUrl(string $path): string
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '//')) {
            return $path;
        }

        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->url($path);
        }

        return asset($path);
    }

    protected function isSameColor(string $a, string $b): bool
    {
        return Color::convertToHex($a) === Color::convertToHex($b);
    }

    protected function paletteFromHex(string $seed): array
    {
        return BrandPalette::fromHex($seed);
    }
}
