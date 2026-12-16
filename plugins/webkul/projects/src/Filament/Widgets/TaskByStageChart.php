<?php

namespace Webkul\Project\Filament\Widgets;

use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Webkul\Project\Models\Task;
use Webkul\Project\Models\TaskStage;
use Webkul\Support\Filament\Widgets\DashboardChartWidget;

class TaskByStageChart extends DashboardChartWidget
{
    use HasWidgetShield, InteractsWithPageFilters;

    protected static ?int $sort = 1;

    protected static function getPagePermission(): ?string
    {
        return 'widget_project_task_by_stage_chart';
    }

    public function getHeading(): string|Htmlable|null
    {
        return __('projects::filament/widgets/task-by-stage.heading.title');
    }

    /**
     * One bar per stage name: every project has its own stages, so the stages that share a name (spaces
     * and half-spaces aside) are counted together, in the order of the first one. With a project filter,
     * only the stages of the chosen projects are shown.
     */
    protected function getData(): array
    {
        $selectedProjects = $this->pageFilters['selectedProjects'] ?? [];

        $stages = TaskStage::query()
            ->when(! empty($selectedProjects), fn (Builder $query) => $query->whereIn('project_id', $selectedProjects))
            ->orderBy('sort')
            ->orderBy('id')
            ->get(['id', 'name']);

        $stageGroups = $stages->groupBy(fn (TaskStage $stage): string => static::stageKey($stage->name));

        $query = Task::query();

        if (! empty($selectedProjects)) {
            $query->whereIn('project_id', $selectedProjects);
        }

        if (! empty($this->pageFilters['selectedAssignees'])) {
            $query->whereHas('users', function ($q) {
                $q->whereIn('users.id', $this->pageFilters['selectedAssignees']);
            });
        }

        if (! empty($this->pageFilters['selectedTags'])) {
            $query->whereHas('tags', function ($q) {
                $q->whereIn('projects_task_tag.tag_id', $this->pageFilters['selectedTags']);
            });
        }

        if (! empty($this->pageFilters['selectedPartners'])) {
            $query->whereIn('parent_id', $this->pageFilters['selectedPartners']);
        }

        $startDate = ! is_null($this->pageFilters['startDate'] ?? null) ?
            Carbon::parse($this->pageFilters['startDate']) :
            null;

        $endDate = ! is_null($this->pageFilters['endDate'] ?? null) ?
            Carbon::parse($this->pageFilters['endDate']) :
            now();

        $countsByStage = $query
            ->when($startDate, fn (Builder $query): Builder => $query->where('created_at', '>=', $startDate))
            ->where('created_at', '<=', $endDate)
            ->whereIn('stage_id', $stages->pluck('id'))
            ->selectRaw('stage_id, COUNT(*) as aggregate')
            ->groupBy('stage_id')
            ->pluck('aggregate', 'stage_id');

        $labels = [];
        $data = [];

        foreach ($stageGroups as $group) {
            $labels[] = $group->first()->name;
            $data[] = $group->sum(fn (TaskStage $stage): int => (int) ($countsByStage[$stage->id] ?? 0));
        }

        $ramp = $this->chartRamp();

        $colors = array_map(fn (int $index): string => $ramp[$index % count($ramp)], array_keys($data));

        return [
            'datasets' => [
                [
                    'label'           => __('projects::filament/widgets/task-by-stage.datasets.label'),
                    'data'            => $data,
                    'backgroundColor' => $colors,
                    'borderRadius'    => 8,
                    'borderSkipped'   => 'bottom',
                    'maxBarThickness' => 34,
                ],
            ],
            'labels' => $labels,
        ];
    }

    /**
     * The name a stage is grouped by: trimmed, lower case, with runs of spaces and half-spaces made one space.
     */
    protected static function stageKey(string $name): string
    {
        return mb_strtolower(trim((string) preg_replace('/[\s\x{200C}]+/u', ' ', $name)));
    }

    protected function getOptions(): array
    {
        return $this->barChartOptions(8);
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
