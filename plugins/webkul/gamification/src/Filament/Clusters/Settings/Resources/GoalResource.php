<?php

namespace Webkul\Gamification\Filament\Clusters\Settings\Resources;

use App\Support\PersianMoney;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Throwable;
use Webkul\Gamification\Enums\GoalMetric;
use Webkul\Gamification\Filament\Clusters\Settings\Resources\GoalResource\Pages\ManageGoals;
use Webkul\Gamification\Models\Goal;
use Webkul\Gamification\Services\Clock;
use Webkul\Gamification\Services\Goals;
use Webkul\PluginManager\Package;
use Webkul\Sale\Models\Team;
use Webkul\Support\Filament\Clusters\Settings;
use Webkul\Support\Models\Company;
use Webkul\Support\Services\CompanyContext;

class GoalResource extends Resource
{
    /**
     * The largest number the target column (15 digits, 4 of them decimals) can hold.
     * Kept as text: as a float it would round up to the first number that no longer fits.
     */
    protected const LARGEST_TARGET = '99999999999.9999';

    protected static ?string $model = Goal::class;

    protected static ?string $cluster = Settings::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-flag';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('gamification::filament/clusters/settings/resources/goal.title');
    }

    public static function getPluralModelLabel(): string
    {
        return __('gamification::filament/clusters/settings/resources/goal.navigation.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('gamification::filament/clusters/settings/resources/goal.navigation.title');
    }

    public static function getNavigationGroup(): string
    {
        return __('gamification::filament/clusters/settings/resources/goal.navigation.group');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label(__('gamification::filament/clusters/settings/resources/goal.form.title'))
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                Select::make('metric')
                    ->label(__('gamification::filament/clusters/settings/resources/goal.form.metric'))
                    ->options(GoalMetric::class)
                    ->required()
                    ->native(false)
                    ->live()
                    ->disabled(fn (?Goal $record): bool => static::hasStarted($record))
                    ->helperText(__('gamification::filament/clusters/settings/resources/goal.form.metric-helper-text', ['count' => Goals::SMALLEST_GROUP_FOR_NUMBERS])),
                TextInput::make('target')
                    ->label(__('gamification::filament/clusters/settings/resources/goal.form.target'))
                    ->required()
                    ->mask(fn (Get $get): ?RawJs => static::isMoneyMetric($get('metric'))
                        ? RawJs::make('$money($input, \'.\', \',\', '.static::currencyDecimals().')')
                        : null)
                    ->stripCharacters(',')
                    ->suffix(fn (Get $get): ?string => static::isMoneyMetric($get('metric')) ? static::currencyLabel() : null)
                    ->extraInputAttributes(['dir' => 'ltr'])
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(self::LARGEST_TARGET)
                    ->disabled(fn (?Goal $record): bool => static::hasStarted($record))
                    ->helperText(__('gamification::filament/clusters/settings/resources/goal.form.locked-helper-text')),
                Select::make('team_id')
                    ->label(__('gamification::filament/clusters/settings/resources/goal.form.team'))
                    ->options(fn (): array => static::teamOptions())
                    ->placeholder(__('gamification::filament/clusters/settings/resources/goal.form.team-placeholder'))
                    ->native(false)
                    ->visible(fn (): bool => Package::isPluginInstalled('sales'))
                    ->helperText(__('gamification::filament/clusters/settings/resources/goal.form.team-helper-text'))
                    ->columnSpanFull(),
                DatePicker::make('starts_on')
                    ->label(__('gamification::filament/clusters/settings/resources/goal.form.starts-on'))
                    ->required()
                    ->native(false)
                    ->disabled(fn (?Goal $record): bool => static::hasStarted($record)),
                DatePicker::make('ends_on')
                    ->label(__('gamification::filament/clusters/settings/resources/goal.form.ends-on'))
                    ->required()
                    ->native(false)
                    ->afterOrEqual('starts_on')
                    ->rule(fn (Get $get, ?Goal $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                        if (! static::movesGoal($record, $get('team_id'), $get('starts_on'), $value)) {
                            return;
                        }

                        $overlapping = static::overlappingGoal($record, $get('team_id'), $get('starts_on'), $value);

                        if ($overlapping !== null) {
                            $fail(__('gamification::filament/clusters/settings/resources/goal.form.overlap', ['title' => $overlapping->title]));
                        }
                    }),
            ])
            ->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label(__('gamification::filament/clusters/settings/resources/goal.table.columns.title'))
                    ->searchable()
                    ->weight('medium'),
                TextColumn::make('metric')
                    ->label(__('gamification::filament/clusters/settings/resources/goal.table.columns.metric')),
                TextColumn::make('team')
                    ->label(__('gamification::filament/clusters/settings/resources/goal.table.columns.team'))
                    ->state(fn (Goal $record): ?string => static::teamNameOf($record))
                    ->placeholder(__('gamification::filament/clusters/settings/resources/goal.form.team-placeholder'))
                    ->visible(fn (): bool => Package::isPluginInstalled('sales')),
                TextColumn::make('company.name')
                    ->label(__('gamification::filament/clusters/settings/resources/goal.table.columns.company'))
                    ->visible(fn (): bool => static::hasSeveralCompanies()),
                TextColumn::make('progress')
                    ->label(__('gamification::filament/clusters/settings/resources/goal.table.columns.progress'))
                    ->state(function (Goal $record): string {
                        $progress = app(Goals::class)->summary($record);

                        return __('gamification::filament/clusters/settings/resources/goal.table.progress', [
                            'value'   => number_format($progress['value']),
                            'target'  => number_format($progress['target']),
                            'percent' => $progress['percent'],
                        ]);
                    }),
                TextColumn::make('starts_on')
                    ->label(__('gamification::filament/clusters/settings/resources/goal.table.columns.starts-on'))
                    ->date()
                    ->sortable(),
                TextColumn::make('ends_on')
                    ->label(__('gamification::filament/clusters/settings/resources/goal.table.columns.ends-on'))
                    ->date()
                    ->sortable(),
            ])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(static::eagerRelations()))
            ->defaultSort('starts_on', 'desc')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->emptyStateHeading(__('gamification::filament/clusters/settings/resources/goal.table.empty.heading'))
            ->emptyStateDescription(__('gamification::filament/clusters/settings/resources/goal.table.empty.description'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGoals::route('/'),
        ];
    }

    /**
     * A goal's measure and target are fixed once its first day has come,
     * so a goal cannot be reached by lowering it.
     */
    protected static function hasStarted(?Goal $record): bool
    {
        return $record !== null
            && $record->starts_on->toDateString() <= app(Clock::class)->today()->toDateString();
    }

    /**
     * Whether saving puts the goal on days or a team it was not on: always for a new goal, and
     * for an existing one only when its first day, its last day or its team changes. So a goal
     * that already shares days with another (one made before the overlap rule) can still get a
     * new title.
     */
    protected static function movesGoal(?Goal $record, mixed $teamId, mixed $startsOn, mixed $endsOn): bool
    {
        if ($record === null) {
            return true;
        }

        return static::dayOf($startsOn) !== $record->starts_on?->toDateString()
            || static::dayOf($endsOn) !== $record->ends_on?->toDateString()
            || (filled($teamId) ? (int) $teamId : null) !== ($record->team_id === null ? null : (int) $record->team_id);
    }

    /**
     * A date field's state as a Y-m-d day, or null when it is empty. A value that is not a
     * date is returned as it is, so it never reads as unchanged.
     */
    protected static function dayOf(mixed $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (Throwable) {
            return (string) $value;
        }
    }

    /**
     * Today shows one goal per team, and one for the whole company, so a second goal for the
     * same team (or the same company without a team) that runs on any of the same days would
     * stay hidden behind the first. This finds that goal, leaving out the one being edited.
     */
    protected static function overlappingGoal(?Goal $record, mixed $teamId, mixed $startsOn, mixed $endsOn): ?Goal
    {
        if (blank($startsOn) || blank($endsOn)) {
            return null;
        }

        $companyId = $record?->company_id ?? app(CompanyContext::class)->currentId();

        return Goal::query()
            ->when($record !== null, fn (Builder $query): Builder => $query->whereKeyNot($record->getKey()))
            ->when(
                filled($teamId),
                fn (Builder $query): Builder => $query->where('team_id', $teamId),
                fn (Builder $query): Builder => $query->whereNull('team_id')
                    ->when($companyId !== null, fn (Builder $query): Builder => $query->where('company_id', $companyId)),
            )
            ->whereDate('starts_on', '<=', $endsOn)
            ->whereDate('ends_on', '>=', $startsOn)
            ->orderBy('starts_on')
            ->first();
    }

    protected static function isMoneyMetric(mixed $metric): bool
    {
        $metric = $metric instanceof GoalMetric ? $metric : GoalMetric::tryFrom((string) $metric);

        return $metric?->isMoney() ?? false;
    }

    protected static function currencyDecimals(): int
    {
        $decimals = current_company()?->currency?->decimal_places;

        return $decimals === null ? 2 : max(0, (int) $decimals);
    }

    /**
     * The currency a money goal is counted in, named the way amounts are shown elsewhere.
     */
    protected static function currencyLabel(): ?string
    {
        $currency = current_company()?->currency;

        if ($currency === null) {
            return null;
        }

        return PersianMoney::isActive() && filled($currency->symbol) ? $currency->symbol : $currency->name;
    }

    /**
     * The sales teams the viewer may see, read through the ERP's own model so its company
     * rule decides. A team outside this list cannot be chosen: the select accepts its own
     * options only.
     *
     * @return array<int, string>
     */
    protected static function teamOptions(): array
    {
        if (! Package::isPluginInstalled('sales')) {
            return [];
        }

        return Team::query()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * The name of the goal's team as the ERP shows it to the viewer. A team the viewer
     * may not see, or one that was deleted, is named by its number only.
     */
    protected static function teamNameOf(Goal $goal): ?string
    {
        if (! $goal->team_id) {
            return null;
        }

        return $goal->team?->name ?? (string) $goal->team_id;
    }

    /**
     * The relations the list prints on every row, loaded with the page of goals in one query
     * each instead of one query per row: the company always, the team while sales is installed.
     *
     * @return array<int, string>
     */
    protected static function eagerRelations(): array
    {
        return Package::isPluginInstalled('sales') ? ['company', 'team'] : ['company'];
    }

    /**
     * The company of a goal is worth a column only while the list can hold goals of more
     * than one company: the viewer works in several, or may see every company.
     */
    protected static function hasSeveralCompanies(): bool
    {
        $context = app(CompanyContext::class);

        return $context->seesAllCompanies()
            ? Company::query()->count() > 1
            : count($context->activeIds()) > 1;
    }
}
