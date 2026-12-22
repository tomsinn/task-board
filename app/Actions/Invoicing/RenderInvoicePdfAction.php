<?php

declare(strict_types=1);

namespace App\Actions\Invoicing;

use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;

final class RenderInvoicePdfAction
{
    /**
     * Render the invoice as a DomPDF document ready for download or mailing.
     */
    public function execute(Invoice $invoice): \Barryvdh\DomPDF\PDF
    {
        $invoice->load(['team', 'client', 'project', 'items']);

        return Pdf::loadView('invoices.pdf', ['invoice' => $invoice])
            ->setPaper('a4');
    }
}
