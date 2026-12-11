<?php

declare(strict_types=1);

namespace App\Http\Requests\Invoicing;

use App\Enums\InvoiceStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInvoiceStatusRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * Valid transitions are enforced by TransitionInvoiceStatusAction.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $transitionalStatuses = array_map(
            fn (InvoiceStatus $case): string => $case->value,
            array_filter(InvoiceStatus::cases(), fn (InvoiceStatus $case): bool => $case !== InvoiceStatus::Draft),
        );

        return [
            'status' => ['required', 'string', Rule::in($transitionalStatuses)],
        ];
    }
}
