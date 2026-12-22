<?php

declare(strict_types=1);

namespace App\Actions\Invoicing;

use App\Enums\InvoiceStatus;
use App\Mail\InvoiceMail;
use App\Models\Invoice;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

final class SendInvoiceEmailAction
{
    public function __construct(
        private readonly TransitionInvoiceStatusAction $transitionInvoiceStatus,
    ) {}

    /**
     * Queue the invoice email to the client (or a custom recipient) and move
     * draft invoices into the sent state.
     *
     * @throws ValidationException when no recipient address can be resolved.
     */
    public function execute(Invoice $invoice, ?string $customEmail = null, ?string $customMessage = null): void
    {
        $invoice->loadMissing('client');

        $custom = $customEmail !== null ? trim($customEmail) : '';
        $recipient = $custom !== ''
            ? $custom
            : trim((string) ($invoice->client->email ?? ''));

        if ($recipient === '') {
            throw ValidationException::withMessages([
                'email' => 'No recipient address available: the client has no email on file. Enter one below.',
            ]);
        }

        $message = $customMessage !== null ? trim($customMessage) : '';

        Mail::to($recipient)->queue(new InvoiceMail($invoice, $message !== '' ? $message : null));

        if ($invoice->status === InvoiceStatus::Draft) {
            $this->transitionInvoiceStatus->execute($invoice, InvoiceStatus::Sent);
        }
    }
}
