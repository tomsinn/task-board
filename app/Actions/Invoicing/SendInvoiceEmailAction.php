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

        $recipient = $this->resolveRecipient($invoice, $customEmail);
        $message = trim((string) $customMessage);

        Mail::to($recipient)->queue(new InvoiceMail($invoice, $message === '' ? null : $message));

        $this->advanceDraftInvoice($invoice);
    }

    /**
     * Resolve the recipient address, preferring a custom override and
     * falling back to the client email on file.
     *
     * @throws ValidationException when no recipient address can be resolved.
     */
    private function resolveRecipient(Invoice $invoice, ?string $customEmail): string
    {
        $custom = $customEmail !== null ? trim($customEmail) : '';
        $recipient = $custom !== '' ? $custom : trim((string) ($invoice->client->email ?? ''));

        if ($recipient === '') {
            throw ValidationException::withMessages([
                'email' => 'No recipient address available: the client has no email on file. Enter one below.',
            ]);
        }

        return $recipient;
    }

    /**
     * Move draft invoices into the sent state after queuing the email.
     */
    private function advanceDraftInvoice(Invoice $invoice): void
    {
        if ($invoice->status === InvoiceStatus::Draft) {
            $this->transitionInvoiceStatus->execute($invoice, InvoiceStatus::Sent);
        }
    }
}
