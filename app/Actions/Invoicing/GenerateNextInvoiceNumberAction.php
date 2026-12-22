<?php

declare(strict_types=1);

namespace App\Actions\Invoicing;

use App\Models\Invoice;

final class GenerateNextInvoiceNumberAction
{
    /**
     * Generate the next sequential invoice number for the given team,
     * e.g. INV-2026-0001, INV-2026-0002, ...
     */
    public function execute(int $teamId): string
    {
        $year = (int) now()->format('Y');
        $prefix = sprintf('INV-%d-', $year);

        $lastNumber = Invoice::query()
            ->where('team_id', $teamId)
            ->where('invoice_number', 'like', $prefix.'%')
            ->orderByDesc('invoice_number')
            ->value('invoice_number');

        $sequence = $lastNumber !== null
            ? (int) substr($lastNumber, strlen($prefix))
            : 0;

        return $prefix.sprintf('%04d', $sequence + 1);
    }
}
