<?php

namespace Webkul\Project\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Webkul\Partner\Rules\ReachableRecord;
use Webkul\Project\Models\Project;
use Webkul\Project\Models\TaskStage;

class TaskStageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');
        $requiredRule = $isUpdate ? ['sometimes', 'required'] : ['required'];

        return [
            'name'       => [...$requiredRule, 'string', 'max:255'],
            'project_id' => [...$requiredRule, 'integer', new ReachableRecord(Project::class, [$this->storedTaskStage()?->project_id])],
        ];
    }

    /**
     * The task stage being updated, or null when one is created. Its project stays valid on an update.
     */
    protected function storedTaskStage(): ?TaskStage
    {
        $taskStageId = $this->route('task_stage');

        return filled($taskStageId) ? TaskStage::query()->withTrashed()->find($taskStageId) : null;
    }

    public function bodyParameters(): array
    {
        return [
            'name' => [
                'description' => 'Task stage name.',
                'example'     => 'Backlog',
            ],
            'project_id' => [
                'description' => 'Project ID this stage belongs to.',
                'example'     => 1,
            ],
        ];
    }
}
