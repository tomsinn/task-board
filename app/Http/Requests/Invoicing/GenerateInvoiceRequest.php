<?php

declare(strict_types=1);

namespace App\Http\Requests\Invoicing;

use App\Models\Client;
use App\Models\Project;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateInvoiceRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * Team membership is enforced by the controller via the InvoicePolicy.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'team_id' => ['required', 'integer', Rule::exists('teams', 'id')],
            'client_id' => [
                'required',
                'integer',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $teamId = $this->input('team_id');

                    $belongs = $teamId !== null
                        && Client::query()->whereKey((int) $value)->where('team_id', (int) $teamId)->exists();

                    if (! $belongs) {
                        $fail('The selected client does not belong to the selected team.');
                    }
                },
            ],
            'project_id' => [
                'nullable',
                'integer',
                Rule::exists('projects', 'id'),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value === null) {
                        return;
                    }

                    $teamId = $this->input('team_id');

                    $belongs = $teamId !== null
                        && Project::query()
                            ->whereKey((int) $value)
                            ->whereHas('teams', fn ($query) => $query->whereKey((int) $teamId))
                            ->exists();

                    if (! $belongs) {
                        $fail('The selected project does not belong to the selected team.');
                    }
                },
            ],
            'issue_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:issue_date'],
            'tax_rate_bps' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'hourly_rate_cents' => ['nullable', 'integer', 'min:0'],
            'time_entry_ids' => ['required', 'array', 'min:1'],
            'time_entry_ids.*' => ['integer', Rule::exists('time_entries', 'id')],
            'notes' => ['nullable', 'string'],
        ];
    }
}
