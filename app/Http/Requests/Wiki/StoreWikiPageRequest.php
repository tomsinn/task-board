<?php

declare(strict_types=1);

namespace App\Http\Requests\Wiki;

use App\Models\Project;
use App\Models\WikiPage;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWikiPageRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * Team membership is enforced by the controller via the WikiPagePolicy.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'team_id' => ['required', 'integer', Rule::exists('teams', 'id')],
            'project_id' => [
                'nullable',
                'integer',
                Rule::exists('projects', 'id'),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value === null) {
                        return;
                    }

                    $belongs = Project::query()
                        ->whereKey((int) $value)
                        ->whereHas('teams', fn (Builder $query): Builder => $query->whereKey((int) $this->input('team_id')))
                        ->exists();

                    if (! $belongs) {
                        $fail('The selected project does not belong to the selected team.');
                    }
                },
            ],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('wiki_pages', 'id'),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value === null) {
                        return;
                    }

                    $belongs = WikiPage::query()
                        ->whereKey((int) $value)
                        ->where('team_id', (int) $this->input('team_id'))
                        ->exists();

                    if (! $belongs) {
                        $fail('The selected parent page does not belong to the selected team.');
                    }
                },
            ],
            'title' => ['required', 'string', 'max:200'],
            'content' => ['nullable', 'string'],
            'icon' => ['nullable', 'string', 'max:16'],
            'is_pinned' => ['boolean'],
        ];
    }
}
