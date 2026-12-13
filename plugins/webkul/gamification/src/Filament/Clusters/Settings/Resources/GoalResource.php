<?php

namespace Webkul\Gamification\Filament\Clusters\Settings\Resources;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Webkul\Gamification\Enums\GoalMetric;
use Webkul\Gamification\Filament\Clusters\Settings\Resources\GoalResource\Pages\ManageGoals;
use Webkul\Gamification\Models\Goal;
use Webkul\Gamification\Services\Clock;
use Webkul\Gamification\Services\Goals;
use Webkul\PluginManager\Package;
use Webkul\Support\Filament\Clusters\Settings;

class GoalResource extends Resource
{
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
                    ->disabled(fn (?Goal $record): bool => static::hasStarted($record))
                    ->helperText(__('gamification::filament/clusters/settings/resources/goal.form.locked-helper-text')),
                TextInput::make('target')
                    ->label(__('gamification::filament/clusters/settings/resources/goal.form.target'))
                    ->required()
                    ->numeric()
                    ->minValue(1)
                    ->disabled(fn (?Goal $record): bool => static::hasStarted($record)),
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
                    ->afterOrEqual('starts_on'),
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
                TextColumn::make('team_id')
                    ->label(__('gamification::filament/clusters/settings/resources/goal.table.columns.team'))
                    ->formatStateUsing(fn (?int $state): string => static::teamOptions()[$state] ?? (string) $state)
                    ->placeholder(__('gamification::filament/clusters/settings/resources/goal.form.team-placeholder')),
                TextColumn::make('progress')
                    ->label(__('gamification::filament/clusters/settings/resources/goal.table.columns.progress'))
                    ->state(function (Goal $record): string {
                        $progress = app(Goals::class)->progress($record);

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
     * @return array<int, string>
     */
    protected static function teamOptions(): array
    {
        if (! Package::isPluginInstalled('sales')) {
            return [];
        }

        return DB::table('sales_teams')
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }
}
