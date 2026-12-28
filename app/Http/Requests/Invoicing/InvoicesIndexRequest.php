<?php

declare(strict_types=1);

namespace App\Http\Requests\Invoicing;

use App\Enums\InvoiceStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InvoicesIndexRequest extends FormRequest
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
            'status' => [
                'nullable',
                'string',
                Rule::in(array_map(
                    fn (InvoiceStatus $case): string => $case->value,
                    InvoiceStatus::cases(),
                )),
            ],
            'week' => ['nullable', 'date'],
        ];
    }
}
