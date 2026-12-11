<?php

declare(strict_types=1);

namespace App\Http\Requests\Wiki;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WikiIndexRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'team_id' => ['nullable', 'integer', Rule::exists('teams', 'id')],
            'project_id' => ['nullable', 'integer', Rule::exists('projects', 'id')],
            'page' => ['nullable', 'string', 'max:255'],
        ];
    }
}
