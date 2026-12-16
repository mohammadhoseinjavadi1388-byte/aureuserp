<?php

namespace Webkul\Project\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Webkul\Partner\Rules\ReachableRecord;
use Webkul\Project\Models\Milestone;
use Webkul\Project\Models\Project;

class MilestoneRequest extends FormRequest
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
            'name'         => [...$requiredRule, 'string', 'max:255'],
            'deadline'     => ['nullable', 'date'],
            'is_completed' => ['nullable', 'boolean'],
            'project_id'   => [...$requiredRule, 'integer', new ReachableRecord(Project::class, [$this->storedMilestone()?->project_id])],
        ];
    }

    /**
     * The milestone being updated, or null when one is created. Its project stays valid on an update.
     */
    protected function storedMilestone(): ?Milestone
    {
        $milestoneId = $this->route('milestone');

        return filled($milestoneId) ? Milestone::query()->find($milestoneId) : null;
    }

    public function bodyParameters(): array
    {
        return [
            'name' => [
                'description' => 'Milestone name.',
                'example'     => 'Phase 1 Signoff',
            ],
            'deadline' => [
                'description' => 'Milestone deadline date-time.',
                'example'     => '2026-03-20 12:00:00',
            ],
            'is_completed' => [
                'description' => 'Completion flag.',
                'example'     => false,
            ],
            'project_id' => [
                'description' => 'Project ID.',
                'example'     => 1,
            ],
        ];
    }
}
