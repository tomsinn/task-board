<?php

declare(strict_types=1);

namespace App\Actions\Invoicing;

use App\Models\Invoice;

final class RecalculateInvoiceTotalsAction
{
    /**
     * Recalculate the subtotal, tax, and total (in integer cents) for the
     * given invoice from its line items.
     *
     * Tax is applied on basis points: total = subtotal + round(subtotal * bps / 10000).
     */
    public function execute(Invoice $invoice): Invoice
    {
        $subtotal = (int) $invoice->items()->sum('amount_cents');
        $tax = (int) round(($subtotal * (int) $invoice->tax_rate_bps) / 10_000);
        $total = $subtotal + $tax;

        $invoice->forceFill([
            'subtotal_cents' => $subtotal,
            'tax_cents' => $tax,
            'total_cents' => $total,
        ])->save();

        return $invoice->refresh();
    }
}
