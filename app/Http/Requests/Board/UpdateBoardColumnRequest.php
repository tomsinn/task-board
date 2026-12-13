<?php

declare(strict_types=1);

namespace App\Http\Requests\Board;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBoardColumnRequest extends FormRequest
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
        return [
            'name' => ['required', 'string', 'max:100'],
            'color' => ['required', 'string', Rule::in(['gray', 'info', 'warning', 'success'])],
            'wip_limit' => ['nullable', 'integer', 'min:1', 'max:999'],
            'is_completed' => ['boolean'],
        ];
    }
}
