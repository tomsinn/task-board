<?php

declare(strict_types=1);

namespace App\Http\Requests\Invoicing;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SendInvoiceEmailRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * Authorization is enforced by InvoiceController::sendEmail via the
     * updateStatus policy ability.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['nullable', 'email', 'max:255'],
            'message' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
