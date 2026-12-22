<?php

declare(strict_types=1);

namespace App\Actions\Invoicing;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use Illuminate\Support\Facades\DB;

final class DeleteDraftInvoiceAction
{
    /**
     * Delete the given draft invoice and return its time entries to the
     * unbilled pool by clearing their invoice references.
     *
     * Line items are removed via cascade. Non-draft invoices cannot be deleted.
     */
    public function execute(Invoice $invoice): void
    {
        if ($invoice->status !== InvoiceStatus::Draft) {
            throw new \InvalidArgumentException('Only draft invoices can be deleted.');
        }

        DB::transaction(function () use ($invoice): void {
            $invoice->timeEntries()->update(['invoice_id' => null]);

            $invoice->delete();
        });
    }
}
