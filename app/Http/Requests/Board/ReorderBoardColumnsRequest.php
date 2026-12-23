<?php

declare(strict_types=1);

namespace App\Http\Requests\Board;

use App\Models\Project;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReorderBoardColumnsRequest extends FormRequest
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
            'column_ids' => ['required', 'array'],
            'column_ids.*' => ['integer', Rule::exists('board_columns', 'id')->where('project_id', $project->getKey())],
        ];
    }
}
