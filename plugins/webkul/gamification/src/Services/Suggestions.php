<?php

namespace Webkul\Gamification\Services;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;
use Throwable;
use Webkul\Chatter\Models\Message;
use Webkul\Gamification\Models\Commitment;
use Webkul\PluginManager\Package;
use Webkul\Project\Enums\TaskState;
use Webkul\Project\Filament\Resources\TaskResource;
use Webkul\Project\Models\Task;

/**
 * Things the ERP already knows are waiting for a person, offered as candidates for today's three.
 * The list is short on purpose: it is a hint, not an inbox.
 */
class Suggestions
{
    public const LIMIT = 6;

    public function __construct(
        protected Clock $clock,
        protected Commitments $commitments,
    ) {}

    /**
     * @param  Collection<int, Commitment>  $picked  what is already on today's list
     * @return Collection<int, array{key: string, kind: string, title: string, context: string|null, due: string|null, is_overdue: bool, source_table: string|null, source_id: int|null, carried_from_id: int|null, url: string|null}>
     */
    public function for(int $userId, Collection $picked): Collection
    {
        $pickedKeys = $picked
            ->filter(fn (Commitment $commitment): bool => $commitment->source_table !== null)
            ->map(fn (Commitment $commitment): string => $commitment->source_table.':'.$commitment->source_id)
            ->all();

        $pickedTitles = $picked->pluck('title')->all();

        return $this->leftovers($userId)
            ->concat($this->activities($userId))
            ->concat($this->tasks($userId))
            ->reject(fn (array $suggestion): bool => in_array($suggestion['key'], $pickedKeys, true)
                || ($suggestion['source_table'] === null && in_array($suggestion['title'], $pickedTitles, true)))
            ->unique('key')
            ->take(self::LIMIT)
            ->values();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    protected function leftovers(int $userId): Collection
    {
        return $this->commitments->leftovers($userId)->map(fn (Commitment $commitment): array => [
            'key'             => $commitment->source_table ? $commitment->source_table.':'.$commitment->source_id : 'commitment:'.$commitment->getKey(),
            'kind'            => 'leftover',
            'title'           => $commitment->title,
            'context'         => null,
            'due'             => $commitment->day->toDateString(),
            'is_overdue'      => false,
            'source_table'    => $commitment->source_table,
            'source_id'       => $commitment->source_id,
            'carried_from_id' => $commitment->getKey(),
            'url'             => null,
        ]);
    }

    /**
     * Planned activities assigned to the person that are due today or already late.
     *
     * @return Collection<int, array<string, mixed>>
     */
    protected function activities(int $userId): Collection
    {
        $today = $this->clock->today()->toDateString();

        return Message::query()
            ->withoutGlobalScopes()
            ->with('activityType')
            ->where('type', 'activity')
            ->where('assigned_to', $userId)
            ->where(fn ($query) => $query->whereNull('date_deadline')->orWhereDate('date_deadline', '<=', $today))
            ->orderByRaw('date_deadline is null')
            ->orderBy('date_deadline')
            ->limit(self::LIMIT)
            ->get()
            ->map(function (Message $activity) use ($today): array {
                $record = $this->recordOf($activity);

                return [
                    'key'             => $activity->getTable().':'.$activity->getKey(),
                    'kind'            => 'activity',
                    'title'           => $activity->summary ?: ($activity->activityType?->name ?? ''),
                    'context'         => $record ? $this->nameOf($record) : null,
                    'due'             => $activity->date_deadline?->toDateString(),
                    'is_overdue'      => $activity->date_deadline !== null && $activity->date_deadline->toDateString() < $today,
                    'source_table'    => $activity->getTable(),
                    'source_id'       => (int) $activity->getKey(),
                    'carried_from_id' => null,
                    'url'             => $record ? $this->urlOf($record) : null,
                ];
            })
            ->filter(fn (array $suggestion): bool => $suggestion['title'] !== '');
    }

    /**
     * Open tasks assigned to the person: late ones first, then the ones due soonest, then starred ones.
     *
     * @return Collection<int, array<string, mixed>>
     */
    protected function tasks(int $userId): Collection
    {
        if (! Package::isPluginInstalled('projects')) {
            return collect();
        }

        $today = $this->clock->today();

        return Task::query()
            ->withoutGlobalScopes()
            ->with('project:id,name')
            ->whereIn('id', fn ($query) => $query->select('task_id')->from('projects_task_users')->where('user_id', $userId))
            ->whereNull('deleted_at')
            ->where('is_active', true)
            ->whereNotIn('state', [TaskState::DONE->value, TaskState::CANCELLED->value])
            ->where(fn ($query) => $query
                ->where('priority', true)
                ->orWhereDate('deadline', '<=', $today->addDays(1)->toDateString()))
            ->orderByRaw('deadline is null')
            ->orderBy('deadline')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (Task $task): array => [
                'key'             => $task->getTable().':'.$task->getKey(),
                'kind'            => 'task',
                'title'           => (string) $task->title,
                'context'         => $task->project?->name,
                'due'             => $task->deadline ? $this->clock->dayOf($task->deadline)->toDateString() : null,
                'is_overdue'      => $task->deadline !== null && $this->clock->dayOf($task->deadline)->lessThan($today),
                'source_table'    => $task->getTable(),
                'source_id'       => (int) $task->getKey(),
                'carried_from_id' => null,
                'url'             => $this->safely(fn (): string => TaskResource::getUrl('view', ['record' => $task])),
            ]);
    }

    /**
     * Where a commitment's ERP record can be opened, if it still exists and has a page.
     */
    public function urlFor(?string $sourceTable, ?int $sourceId): ?string
    {
        if ($sourceTable === null || $sourceId === null) {
            return null;
        }

        if ($sourceTable === (new Message)->getTable()) {
            $activity = Message::query()->withoutGlobalScopes()->find($sourceId);
            $record = $activity ? $this->recordOf($activity) : null;

            return $record ? $this->urlOf($record) : null;
        }

        if (Package::isPluginInstalled('projects') && $sourceTable === (new Task)->getTable()) {
            return $this->safely(fn (): string => TaskResource::getUrl('view', ['record' => $sourceId]));
        }

        return null;
    }

    protected function recordOf(Message $activity): ?object
    {
        $class = Relation::getMorphedModel($activity->messageable_type) ?? $activity->messageable_type;

        if (! $class || ! class_exists($class)) {
            return null;
        }

        return $this->safely(fn () => $class::query()->withoutGlobalScopes()->find($activity->messageable_id));
    }

    protected function nameOf(object $record): ?string
    {
        $attribute = property_exists($record, 'recordTitleAttribute') ? $record->recordTitleAttribute : null;

        $name = $record->name ?? ($attribute ? $record->getAttribute($attribute) : null) ?? $record->title ?? null;

        return $name === null ? null : (string) $name;
    }

    protected function urlOf(object $record): ?string
    {
        if (! method_exists($record, 'getChatterResourceUrl')) {
            return null;
        }

        return $this->safely(fn (): ?string => ((string) $record->getChatterResourceUrl()) ?: null);
    }

    /**
     * A missing page or a deleted record must not break the Today page: the link is simply left out.
     *
     * @template TValue
     *
     * @param  callable(): TValue  $callback
     * @return TValue|null
     */
    protected function safely(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (Throwable) {
            return null;
        }
    }
}
