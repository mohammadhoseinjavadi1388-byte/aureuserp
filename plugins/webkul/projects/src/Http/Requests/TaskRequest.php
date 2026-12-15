<?php

namespace Webkul\Project\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Webkul\Partner\Models\Partner;
use Webkul\Partner\Rules\ReachableRecord;
use Webkul\Project\Enums\TaskState;
use Webkul\Project\Models\Milestone;
use Webkul\Project\Models\Project;
use Webkul\Project\Models\Task;

class TaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');
        $requiredRule = $isUpdate ? ['sometimes', 'required'] : ['required'];

        $storedTask = $this->storedTask();

        return [
            'title'           => [...$requiredRule, 'string', 'max:255'],
            'description'     => ['nullable', 'string'],
            'state'           => [...$requiredRule, 'string', Rule::enum(TaskState::class)],
            'stage_id'        => [...$requiredRule, 'integer', 'exists:projects_task_stages,id'],
            'project_id'      => ['nullable', 'integer', new ReachableRecord(Project::class, [$storedTask?->project_id])],
            'milestone_id'    => ['nullable', 'integer', 'exists:projects_milestones,id'],
            'partner_id'      => ['nullable', 'integer', new ReachableRecord(Partner::class, [$storedTask?->partner_id, $this->projectCustomerId($storedTask)])],
            'parent_id'       => ['nullable', 'integer', new ReachableRecord(Task::class, [$storedTask?->parent_id])],
            'deadline'        => ['nullable', 'date'],
            'allocated_hours' => ['nullable', 'numeric', 'min:0'],
            'priority'        => ['nullable', 'boolean'],
            'users'           => ['nullable', 'array'],
            'users.*'         => ['integer', 'exists:users,id'],
            'tags'            => ['nullable', 'array'],
            'tags.*'          => ['integer', 'exists:projects_tags,id'],
        ];
    }

    /**
     * The task being updated, read through its ownership scope, or null when one is created.
     * Its project, customer and parent task stay valid on an update.
     */
    protected function storedTask(): ?Task
    {
        $taskId = $this->route('task');

        return filled($taskId) ? Task::query()->withTrashed()->find($taskId) : null;
    }

    /**
     * The customer of the task's project. The panel fills it in as the task's customer when a
     * project is picked, so it is accepted even when the user does not own that customer.
     */
    protected function projectCustomerId(?Task $storedTask): ?int
    {
        $projectId = $this->has('project_id') ? $this->input('project_id') : $storedTask?->project_id;

        if (blank($projectId) || ! is_scalar($projectId)) {
            return null;
        }

        return Project::query()->withTrashed()->find($projectId)?->partner_id;
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $taskId = $this->route('task');
            $existingTask = $taskId ? Task::find($taskId) : null;

            $effectiveProjectId = $this->has('project_id')
                ? $this->input('project_id')
                : $existingTask?->project_id;

            $effectiveMilestoneId = $this->exists('milestone_id')
                ? $this->input('milestone_id')
                : $existingTask?->milestone_id;

            if (! $effectiveMilestoneId) {
                return;
            }

            if (! $effectiveProjectId) {
                $validator->errors()->add('project_id', 'The project field is required when milestone is selected.');

                return;
            }

            $exists = Milestone::query()
                ->where('id', $effectiveMilestoneId)
                ->where('project_id', $effectiveProjectId)
                ->exists();

            if (! $exists) {
                $validator->errors()->add('milestone_id', 'The selected milestone does not belong to the selected project.');
            }
        });
    }

    public function bodyParameters(): array
    {
        return [
            'title' => [
                'description' => 'Task title.',
                'example'     => 'Prepare homepage wireframe',
            ],
            'description' => [
                'description' => 'Task description.',
                'example'     => 'Create initial wireframe and review notes.',
            ],
            'state' => [
                'description' => 'Task state.',
                'example'     => 'in_progress',
            ],
            'stage_id' => [
                'description' => 'Task stage ID.',
                'example'     => 1,
            ],
            'project_id' => [
                'description' => 'Project ID.',
                'example'     => 1,
            ],
            'milestone_id' => [
                'description' => 'Milestone ID.',
                'example'     => 1,
            ],
            'partner_id' => [
                'description' => 'Customer ID.',
                'example'     => 1,
            ],
            'parent_id' => [
                'description' => 'Parent task ID for sub-task.',
                'example'     => 10,
            ],
            'deadline' => [
                'description' => 'Task deadline date-time.',
                'example'     => '2026-03-10 18:00:00',
            ],
            'allocated_hours' => [
                'description' => 'Allocated effort in hours.',
                'example'     => 12,
            ],
            'priority' => [
                'description' => 'Priority flag.',
                'example'     => true,
            ],
            'users' => [
                'description' => 'Assigned user IDs.',
                'example'     => [1, 2],
            ],
            'tags' => [
                'description' => 'Task tag IDs.',
                'example'     => [1, 3],
            ],
        ];
    }
}
