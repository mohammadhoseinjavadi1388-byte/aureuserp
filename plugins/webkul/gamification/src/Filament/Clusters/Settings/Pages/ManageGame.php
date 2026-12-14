<?php

namespace Webkul\Gamification\Filament\Clusters\Settings\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use DateTimeZone;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Webkul\Gamification\Enums\PointRule;
use Webkul\Gamification\Settings\GamificationSettings;
use Webkul\Support\Filament\Clusters\Settings;

class ManageGame extends SettingsPage
{
    use HasPageShield;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-trophy';

    protected static string $settings = GamificationSettings::class;

    protected static ?string $cluster = Settings::class;

    protected static ?int $navigationSort = 1;

    protected static function getPagePermission(): ?string
    {
        return 'page_gamification_manage_game';
    }

    public static function getNavigationGroup(): string
    {
        return __('gamification::filament/clusters/settings/resources/goal.navigation.group');
    }

    public function getBreadcrumbs(): array
    {
        return [
            __('gamification::filament/clusters/settings/pages/manage-game.title'),
        ];
    }

    public function getTitle(): string
    {
        return __('gamification::filament/clusters/settings/pages/manage-game.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('gamification::filament/clusters/settings/pages/manage-game.title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('gamification::filament/clusters/settings/pages/manage-game.sections.points.title'))
                    ->description(__('gamification::filament/clusters/settings/pages/manage-game.sections.points.description'))
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        ...array_map(
                            fn (PointRule $rule): TextInput => TextInput::make($rule->pointsSetting())
                                ->label($rule->getLabel())
                                ->helperText($rule->getHelp())
                                ->numeric()
                                ->integer()
                                ->minValue(0)
                                ->maxValue(1000)
                                ->required(),
                            PointRule::cases(),
                        ),
                    ]),
                Section::make(__('gamification::filament/clusters/settings/pages/manage-game.sections.fair-play.title'))
                    ->description(__('gamification::filament/clusters/settings/pages/manage-game.sections.fair-play.description'))
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Toggle::make('two_person_rule')
                            ->label(__('gamification::filament/clusters/settings/pages/manage-game.form.two-person-rule'))
                            ->helperText(__('gamification::filament/clusters/settings/pages/manage-game.form.two-person-rule-helper-text'))
                            ->columnSpanFull(),
                        TextInput::make('self_made_delay_minutes')
                            ->label(__('gamification::filament/clusters/settings/pages/manage-game.form.self-made-delay'))
                            ->helperText(__('gamification::filament/clusters/settings/pages/manage-game.form.self-made-delay-helper-text'))
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(10080)
                            ->required()
                            ->columnSpanFull(),
                        ...array_map(
                            fn (PointRule $rule): TextInput => TextInput::make($rule->dailyCapSetting())
                                ->label(__('gamification::filament/clusters/settings/pages/manage-game.form.daily-cap', ['rule' => $rule->getLabel()]))
                                ->numeric()
                                ->integer()
                                ->minValue(0)
                                ->maxValue(100)
                                ->required(),
                            array_filter(PointRule::cases(), fn (PointRule $rule): bool => $rule->dailyCapSetting() !== null),
                        ),
                    ]),
                Section::make(__('gamification::filament/clusters/settings/pages/manage-game.sections.chain.title'))
                    ->description(__('gamification::filament/clusters/settings/pages/manage-game.sections.chain.description'))
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        CheckboxList::make('work_days')
                            ->label(__('gamification::filament/clusters/settings/pages/manage-game.form.work-days'))
                            ->options(fn (): array => collect([6, 0, 1, 2, 3, 4, 5])
                                ->mapWithKeys(fn (int $day): array => [$day => __('gamification::filament/clusters/settings/pages/manage-game.weekdays.'.$day)])
                                ->all())
                            ->columns(['default' => 2, 'md' => 4])
                            ->required()
                            ->columnSpanFull(),
                        TextInput::make('streak_freezes_per_month')
                            ->label(__('gamification::filament/clusters/settings/pages/manage-game.form.forgiveness'))
                            ->helperText(__('gamification::filament/clusters/settings/pages/manage-game.form.forgiveness-helper-text'))
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(10)
                            ->required(),
                        Select::make('timezone')
                            ->label(__('gamification::filament/clusters/settings/pages/manage-game.form.timezone'))
                            ->helperText(__('gamification::filament/clusters/settings/pages/manage-game.form.timezone-helper-text'))
                            ->options(fn (): array => array_combine(DateTimeZone::listIdentifiers(), DateTimeZone::listIdentifiers()))
                            ->searchable()
                            ->native(false)
                            ->required(),
                    ]),
                Section::make(__('gamification::filament/clusters/settings/pages/manage-game.sections.goal.title'))
                    ->schema([
                        Toggle::make('show_goal_amounts')
                            ->label(__('gamification::filament/clusters/settings/pages/manage-game.form.show-goal-amounts'))
                            ->helperText(__('gamification::filament/clusters/settings/pages/manage-game.form.show-goal-amounts-helper-text')),
                    ]),
            ]);
    }

    /**
     * Checkbox values arrive as text; working days are stored as day-of-week numbers.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['work_days'] = array_values(array_map('intval', $data['work_days'] ?? []));

        return $data;
    }
}
