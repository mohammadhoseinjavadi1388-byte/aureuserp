<?php

use App\Support\BridgePalette;
use Filament\Support\Colors\Color;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        foreach ($this->replacements() as $name => [$previous, $bridge]) {
            $this->replace($name, $previous, $bridge);
        }
    }

    public function down(): void
    {
        foreach ($this->replacements() as $name => [$previous, $bridge]) {
            $this->replace($name, $bridge, $previous);
        }
    }

    /**
     * Brand settings that still hold the value they shipped with move to the Bridge value.
     * A value someone picked on the branding page is left alone.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    private function replacements(): array
    {
        $bridge = BridgePalette::brandColorDefaults();

        return [
            'primary_color' => [Color::convertToHex(Color::Blue[600]), $bridge['primary_color']],
            'success_color' => [Color::convertToHex(Color::Green[600]), $bridge['success_color']],
            'warning_color' => [Color::convertToHex(Color::Amber[600]), $bridge['warning_color']],
            'light_logo'    => ['images/logo.svg', BridgePalette::LIGHT_LOGO],
            'dark_logo'     => ['images/logo.svg', BridgePalette::DARK_LOGO],
            'favicon'       => ['images/favicon.ico', BridgePalette::FAVICON],
            'logo_height'   => ['2rem', BridgePalette::LOGO_HEIGHT],
        ];
    }

    private function replace(string $name, string $from, string $to): void
    {
        $this->migrator->update(
            'branding.'.$name,
            fn (?string $value): ?string => ($value === null || strcasecmp($value, $from) === 0) ? $to : $value,
        );
    }
};
