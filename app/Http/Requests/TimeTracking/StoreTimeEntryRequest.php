<?php

declare(strict_types=1);

namespace App\Http\Requests\TimeTracking;

use App\Models\Task;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTimeEntryRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * Project visibility is enforced by the controller via the TimeEntryPolicy.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'project_id' => ['required', 'integer', Rule::exists('projects', 'id')],
            'task_id' => [
                'nullable',
                'integer',
                Rule::exists('tasks', 'id'),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value === null) {
                        return;
                    }

                    $projectId = $this->input('project_id');

                    $belongs = $projectId !== null
                        && Task::query()->whereKey((int) $value)->where('project_id', (int) $projectId)->exists();

                    if (! $belongs) {
                        $fail('The selected task does not belong to the selected project.');
                    }
                },
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'started_at' => ['required', 'date'],
            'duration_seconds' => ['required', 'integer', 'min:60', 'max:86400'],
            'is_billable' => ['boolean'],
        ];
    }
}
