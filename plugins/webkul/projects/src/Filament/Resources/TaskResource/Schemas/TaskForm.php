<?php

namespace Webkul\Project\Filament\Resources\TaskResource\Schemas;

use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Webkul\Field\Filament\Forms\Components\ProgressStepper as FormProgressStepper;
use Webkul\Partner\Filament\Resources\PartnerResource;
use Webkul\Partner\Models\Partner;
use Webkul\Partner\Rules\ReachableRecord;
use Webkul\Project\Enums\TaskState;
use Webkul\Project\Filament\Clusters\Configurations\Resources\MilestoneResource;
use Webkul\Project\Filament\Clusters\Configurations\Resources\TagResource;
use Webkul\Project\Filament\Resources\ProjectResource;
use Webkul\Project\Filament\Resources\TaskResource;
use Webkul\Project\Models\Project;
use Webkul\Project\Models\Task;
use Webkul\Project\Models\TaskStage;
use Webkul\Security\Filament\Resources\UserResource;

class TaskForm
{
    public static function configure(Schema $schema, array $customFormFields = []): Schema
    {
        return $schema
            ->components([
                Group::make()
                    ->schema([
                        FormProgressStepper::make('stage_id')
                            ->label(__('projects::filament/resources/task.form.sections.general.fields.stage'))
                            ->hiddenLabel()
                            ->inline()
                            ->required()
                            ->options(fn (Get $get, ?Task $record) => TaskStage::where('project_id', $get('project_id') ?? $record?->project_id)->orderBy('sort')->get()->mapWithKeys(fn ($stage) => [$stage->id => $stage->name]))
                            ->default(fn (Get $get) => TaskResource::getDefaultStageId($get('project_id')))
                            ->validationMessages([
                                'required' => fn (Get $get, ?Task $record): string => filled($get('project_id') ?? $record?->project_id)
                                    ? __('projects::filament/resources/task.form.sections.general.fields.stage-missing')
                                    : __('projects::filament/resources/task.form.sections.general.fields.stage-needs-project'),
                            ]),
                        Section::make(__('projects::filament/resources/task.form.sections.general.title'))
                            ->schema([
                                TextInput::make('title')
                                    ->label(__('projects::filament/resources/task.form.sections.general.fields.title'))
                                    ->required()
                                    ->maxLength(255)
                                    ->autofocus()
                                    ->placeholder(__('projects::filament/resources/task.form.sections.general.fields.title-placeholder'))
                                    ->extraInputAttributes(['style' => 'font-size: 1.25rem;height: 2.5rem;']),
                                ToggleButtons::make('state')
                                    ->label(__('projects::filament/resources/task.form.sections.general.fields.state'))
                                    ->required()
                                    ->default(TaskState::IN_PROGRESS)
                                    ->inline()
                                    ->options(TaskState::options())
                                    ->colors(TaskState::colors())
                                    ->icons(TaskState::icons()),
                                Select::make('tags')
                                    ->label(__('projects::filament/resources/task.form.sections.general.fields.tags'))
                                    ->relationship(name: 'tags', titleAttribute: 'name')
                                    ->multiple()
                                    ->searchable()
                                    ->preload()
                                    ->createOptionForm([
                                        Group::make()
                                            ->schema([
                                                TextInput::make('name')
                                                    ->label(__('projects::filament/resources/task.form.sections.general.fields.name'))
                                                    ->required()
                                                    ->maxLength(255)
                                                    ->unique('projects_tags'),
                                                ColorPicker::make('color')
                                                    ->default('#808080')
                                                    ->hexColor()
                                                    ->label(__('projects::filament/resources/task.form.sections.general.fields.color')),
                                            ])->columns(2),
                                    ])
                                    ->createOptionAction(fn (Action $action): Action => $action->authorize(fn (): bool => TagResource::canCreate())),
                                RichEditor::make('description')
                                    ->label(__('projects::filament/resources/task.form.sections.general.fields.description')),
                            ]),

                        Section::make(__('projects::filament/resources/task.form.sections.additional.title'))
                            ->visible(! empty($customFormFields))
                            ->schema($customFormFields),
                    ])
                    ->columnSpan(['lg' => 2]),

                Group::make()
                    ->schema([
                        Section::make(__('projects::filament/resources/task.form.sections.settings.title'))
                            ->schema([
                                Select::make('project_id')
                                    ->label(__('projects::filament/resources/task.form.sections.settings.fields.project'))
                                    ->relationship('project', 'name', modifyQueryUsing: fn (Builder $query, $state) => $query->withTrashed()->where(hide_deleted_unless_selected($state)))
                                    ->getOptionLabelFromRecordUsing(function (Model $record): string {
                                        return $record->name.($record->trashed() ? ' ('.__('Deleted').')' : '');
                                    })
                                    ->disableOptionWhen(function ($label) {
                                        return str_contains($label, ' ('.__('Deleted').')');
                                    })
                                    ->preload()
                                    ->searchable()
                                    ->preload()
                                    ->live()
                                    ->createOptionForm(fn (Schema $schema): Schema => ProjectResource::form($schema))
                                    ->createOptionUsing(function (Select $component, array $data, Schema $schema): int {
                                        $project = $component->getRelationship()->newModelInstance();
                                        $project->fill($data);
                                        $project->save();

                                        $schema->model($project)->saveRelationships();

                                        $project->createDefaultTaskStages();

                                        return $project->getKey();
                                    })
                                    ->createOptionAction(fn (Action $action): Action => $action->authorize(fn (): bool => ProjectResource::canCreate()))
                                    ->afterStateUpdated(function (Set $set, $state) {
                                        $set('milestone_id', null);
                                        $set('stage_id', TaskResource::getDefaultStageId($state));
                                        $project = $state ? Project::find($state) : null;
                                        $set('partner_id', $project?->partner_id);
                                    }),
                                Select::make('milestone_id')
                                    ->label(__('projects::filament/resources/task.form.sections.settings.fields.milestone'))
                                    ->relationship(
                                        name: 'milestone',
                                        titleAttribute: 'name',
                                        modifyQueryUsing: fn (Get $get, Builder $query) => $query->where('project_id', $get('project_id')),
                                    )
                                    ->searchable()
                                    ->preload()
                                    ->hintIcon('heroicon-m-question-mark-circle', tooltip: __('projects::filament/resources/task.form.sections.settings.fields.milestone-hint-text'))
                                    ->createOptionForm(fn ($get) => [
                                        TextInput::make('name')
                                            ->label(__('projects::filament/resources/task.form.sections.settings.fields.name'))
                                            ->required()
                                            ->maxLength(255),
                                        DateTimePicker::make('deadline')
                                            ->label(__('projects::filament/resources/task.form.sections.settings.fields.deadline'))
                                            ->native(false)
                                            ->suffixIcon('heroicon-o-clock'),
                                        Toggle::make('is_completed')
                                            ->label(__('projects::filament/resources/task.form.sections.settings.fields.is-completed'))
                                            ->required(),
                                        Hidden::make('project_id')
                                            ->default($get('project_id')),
                                    ])
                                    ->createOptionAction(fn (Action $action): Action => $action->authorize(fn (): bool => MilestoneResource::canCreate()))
                                    ->hidden(function (Get $get) {
                                        $project = Project::find($get('project_id'));

                                        if (! $project) {
                                            return true;
                                        }

                                        if (! TaskResource::getTaskSettings()->enable_milestones) {
                                            return true;
                                        }

                                        return ! $project->allow_milestones;
                                    })
                                    ->visible(TaskResource::getTaskSettings()->enable_milestones),
                                Select::make('partner_id')
                                    ->label(__('projects::filament/resources/task.form.sections.settings.fields.customer'))
                                    ->relationship(
                                        'partner',
                                        'name',
                                        modifyQueryUsing: fn (Builder $query, Get $get, ?Model $record, mixed $livewire): Builder => $query
                                            ->where(ReachableRecord::ownedOrSelected(fn (): array => static::allowedCustomerIds($record, $get('project_id'), $livewire))),
                                    )
                                    ->rule(fn (Get $get, ?Model $record, mixed $livewire): ReachableRecord => new ReachableRecord(Partner::class, static::allowedCustomerIds($record, $get('project_id'), $livewire)))
                                    ->validationMessages(ReachableRecord::selectMessages())
                                    ->searchable()
                                    ->preload()
                                    ->createOptionForm(fn (Schema $schema): Schema => PartnerResource::form($schema))
                                    ->editOptionForm(fn (Schema $schema): Schema => PartnerResource::form($schema))
                                    ->editOptionAction(fn (Action $action): Action => $action->authorize(fn (Select $component): bool => ReachableRecord::reaches($component->getSelectedRecord()))),
                                Select::make('users')
                                    ->label(__('projects::filament/resources/task.form.sections.settings.fields.assignees'))
                                    ->relationship('users', 'name')
                                    ->searchable()
                                    ->multiple()
                                    ->preload()
                                    ->createOptionForm(fn (Schema $schema) => UserResource::form($schema))
                                    ->createOptionAction(fn (Action $action): Action => $action->authorize(fn (): bool => UserResource::canCreate())),
                                DateTimePicker::make('deadline')
                                    ->label(__('projects::filament/resources/task.form.sections.settings.fields.deadline'))
                                    ->native(false)
                                    ->suffixIcon('heroicon-o-calendar'),
                                TextInput::make('allocated_hours')
                                    ->label(__('projects::filament/resources/task.form.sections.settings.fields.allocated-hours'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(99999999999)
                                    ->suffixIcon('heroicon-o-clock')
                                    ->helperText(__('projects::filament/resources/task.form.sections.settings.fields.allocated-hours-helper-text'))
                                    ->dehydrateStateUsing(fn ($state) => $state ?: 0)
                                    ->visible(TaskResource::getTimeSettings()->enable_timesheets),
                            ]),
                    ]),
            ])
            ->columns(3);
    }

    /**
     * The customers the form keeps or fills in although the user may not own them, all read on the
     * server: the one stored on the task, the customer of the picked project, and on a sub-task
     * form the customer of the parent task.
     *
     * @return array<int, int|null>
     */
    protected static function allowedCustomerIds(?Model $record, mixed $projectId, mixed $livewire): array
    {
        return [
            $record?->getAttribute('partner_id'),
            static::projectCustomerId($projectId),
            static::parentTaskCustomerId($livewire),
        ];
    }

    /**
     * The customer of the picked project. The form copies it in when a project is picked, so it
     * stays selectable even when the user does not own that customer, as the API accepts it. The
     * project is read through its ownership scope, so only a project the user reaches counts.
     */
    protected static function projectCustomerId(mixed $projectId): ?int
    {
        if (blank($projectId) || ! is_scalar($projectId)) {
            return null;
        }

        return Project::query()->withTrashed()->find($projectId)?->partner_id;
    }

    /**
     * The customer of the parent task on a sub-task page, which copies it into a new sub-task. The
     * page loaded the parent task through the task resource, so the user reaches it.
     */
    protected static function parentTaskCustomerId(mixed $livewire): ?int
    {
        if (! is_object($livewire) || ! method_exists($livewire, 'getOwnerRecord')) {
            return null;
        }

        $parentTask = $livewire->getOwnerRecord();

        return $parentTask instanceof Task ? $parentTask->partner_id : null;
    }
}
