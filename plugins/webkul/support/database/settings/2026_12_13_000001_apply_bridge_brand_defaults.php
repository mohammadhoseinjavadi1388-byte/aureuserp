<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;
use Spatie\LaravelSettings\SettingsRepositories\SettingsRepository;

return new class extends SettingsMigration
{
    /**
     * The six brand colours as they were first shipped.
     *
     * @var array<string, string>
     */
    private const SHIPPED_COLORS = [
        'primary_color' => '#155dfc',
        'gray_color'    => '#52525c',
        'danger_color'  => '#e7000b',
        'info_color'    => '#155dfc',
        'success_color' => '#00a63e',
        'warning_color' => '#e17100',
    ];

    /**
     * The same six colours once this migration has run on an untouched install.
     *
     * @var array<string, string>
     */
    private const BRIDGE_COLORS = [
        'primary_color' => '#27272a',
        'gray_color'    => '#52525c',
        'danger_color'  => '#e7000b',
        'info_color'    => '#155dfc',
        'success_color' => '#009966',
        'warning_color' => '#f54900',
    ];

    private const SHIPPED_LOGO = 'images/logo.svg';

    private const BRIDGE_LOGO = 'images/bridge-mark.svg';

    public function up(): void
    {
        $stored = $this->stored();

        $this->apply(
            forward: true,
            moveColors: $this->holds($stored, self::SHIPPED_COLORS),
            moveLogoHeight: $this->matches($stored['light_logo'] ?? null, self::SHIPPED_LOGO),
        );
    }

    public function down(): void
    {
        $stored = $this->stored();

        $this->apply(
            forward: false,
            moveColors: $this->holds($stored, self::BRIDGE_COLORS),
            moveLogoHeight: $this->matches($stored['light_logo'] ?? null, self::BRIDGE_LOGO),
        );
    }

    /**
     * Brand settings that still hold the value they shipped with move to the Bridge value.
     * The values are written out on purpose: this migration must keep doing the same thing
     * after the defaults in App\Support\BridgePalette change.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    private function replacements(): array
    {
        return [
            'primary_color' => [self::SHIPPED_COLORS['primary_color'], self::BRIDGE_COLORS['primary_color']],
            'success_color' => [self::SHIPPED_COLORS['success_color'], self::BRIDGE_COLORS['success_color']],
            'warning_color' => [self::SHIPPED_COLORS['warning_color'], self::BRIDGE_COLORS['warning_color']],
            'light_logo'    => [self::SHIPPED_LOGO, self::BRIDGE_LOGO],
            'dark_logo'     => [self::SHIPPED_LOGO, 'images/bridge-mark-dark.svg'],
            'favicon'       => ['images/favicon.ico', 'images/bridge-mark.svg'],
            'logo_height'   => ['2rem', '2.5rem'],
        ];
    }

    /**
     * A colour moves only while all six colours are the untouched set, so a palette picked on the
     * branding page keeps every one of its colours even where one of them equals an old default.
     * The logo height moves only while the logo itself is the untouched one.
     */
    private function apply(bool $forward, bool $moveColors, bool $moveLogoHeight): void
    {
        foreach ($this->replacements() as $name => [$shipped, $bridge]) {
            if (str_ends_with($name, '_color') && ! $moveColors) {
                continue;
            }

            if ($name === 'logo_height' && ! $moveLogoHeight) {
                continue;
            }

            if ($forward) {
                $this->replace($name, $shipped, $bridge);
            } else {
                $this->replace($name, $bridge, $shipped);
            }
        }
    }

    /**
     * The branding rows as they are stored, read from the repository the migrator writes to.
     * The settings class is not resolved here, because it fails to load as soon as a later
     * release gives it a property that its own, later migration has not created yet.
     *
     * @return array<string, mixed>
     */
    private function stored(): array
    {
        return app(SettingsRepository::class)->getPropertiesInGroup('branding');
    }

    /**
     * @param  array<string, mixed>  $stored
     * @param  array<string, string>  $expected
     */
    private function holds(array $stored, array $expected): bool
    {
        foreach ($expected as $name => $value) {
            if (! $this->matches($stored[$name] ?? null, $value)) {
                return false;
            }
        }

        return true;
    }

    private function matches(mixed $value, string $expected): bool
    {
        return $value === null || (is_string($value) && strcasecmp($value, $expected) === 0);
    }

    private function replace(string $name, string $from, string $to): void
    {
        $this->migrator->update(
            'branding.'.$name,
            fn (mixed $value): mixed => $this->matches($value, $from) ? $to : $value,
        );
    }
};
