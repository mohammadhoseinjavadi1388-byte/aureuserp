<?php

namespace Webkul\Gamification\Filament\Clusters\Settings\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use DateTimeZone;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use IntlTimeZone;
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

    /**
     * Points are a motivation aid only; the owner reads that before changing any rule.
     */
    public function getSubheading(): string
    {
        return __('gamification::filament/clusters/settings/pages/manage-game.pay-notice');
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
                                ->helperText($rule->getSummary())
                                ->hintAction($this->detailsAction('details_'.$rule->value, $rule->getLabel(), $rule->getHelp()))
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
                            ->hintAction($this->detailsAction(
                                'details_two_person_rule',
                                __('gamification::filament/clusters/settings/pages/manage-game.form.two-person-rule'),
                                __('gamification::filament/clusters/settings/pages/manage-game.form.two-person-rule-details'),
                            ))
                            ->columnSpanFull(),
                        TextInput::make('self_made_delay_minutes')
                            ->label(__('gamification::filament/clusters/settings/pages/manage-game.form.self-made-delay'))
                            ->helperText(__('gamification::filament/clusters/settings/pages/manage-game.form.self-made-delay-helper-text'))
                            ->hintAction($this->detailsAction(
                                'details_self_made_delay',
                                __('gamification::filament/clusters/settings/pages/manage-game.form.self-made-delay'),
                                __('gamification::filament/clusters/settings/pages/manage-game.form.self-made-delay-details'),
                            ))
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
                            ->gridDirection('row')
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
                            ->options(fn (): array => static::timeZoneOptions())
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
     * A small "More" link beside a field that opens the full rule, so the form itself
     * stays one short sentence per field and the detail is one tap away on any device.
     */
    protected function detailsAction(string $name, string $heading, string $details): Action
    {
        return Action::make($name)
            ->label(__('gamification::filament/clusters/settings/pages/manage-game.form.details'))
            ->link()
            ->modalHeading($heading)
            ->modalDescription($details)
            ->modalWidth(Width::Large)
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('filament::components/modal.actions.close.label'));
    }

    /**
     * Every time zone, named in the reader's language with its identifier beside it, the way
     * the employee form names them («وقت ایران (Asia/Tehran)»). Without the intl extension
     * a time zone is shown by its identifier alone.
     *
     * @return array<string, string>
     */
    protected static function timeZoneOptions(): array
    {
        static $options = [];

        $locale = app()->getLocale();

        return $options[$locale] ??= collect(DateTimeZone::listIdentifiers())
            ->mapWithKeys(function (string $timeZone) use ($locale): array {
                $name = class_exists(IntlTimeZone::class)
                    ? IntlTimeZone::createTimeZone($timeZone)->getDisplayName(false, IntlTimeZone::DISPLAY_GENERIC_LOCATION, $locale)
                    : false;

                return [$timeZone => filled($name) ? $name.' ('.$timeZone.')' : $timeZone];
            })
            ->all();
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
