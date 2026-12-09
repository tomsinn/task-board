<?php

declare(strict_types=1);

namespace App\Http\Requests\Sprint;

use App\Enums\SprintStatus;
use App\Models\Project;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompleteSprintRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * Board membership is enforced by the controller via the ProjectPolicy.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Project $project */
        $project = $this->route('project');

        return [
            'target_sprint_id' => [
                'nullable',
                'integer',
                Rule::exists('sprints', 'id')
                    ->where('project_id', $project->getKey())
                    ->where('status', SprintStatus::Planning->value),
            ],
        ];
    }
}
