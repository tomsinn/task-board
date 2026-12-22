<?php

declare(strict_types=1);

namespace App\Actions\Invoicing;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use Illuminate\Support\Facades\DB;

final class TransitionInvoiceStatusAction
{
    /**
     * Allowed status transitions.
     *
     * @var array<string, list<string>>
     */
    private const ALLOWED_TRANSITIONS = [
        InvoiceStatus::Draft->value => [InvoiceStatus::Sent->value, InvoiceStatus::Void->value],
        InvoiceStatus::Sent->value => [InvoiceStatus::Paid->value, InvoiceStatus::Void->value],
        InvoiceStatus::Paid->value => [],
        InvoiceStatus::Void->value => [],
    ];

    /**
     * Transition the given invoice to the new status.
     *
     * @throws \InvalidArgumentException when the transition is not allowed.
     */
    public function execute(Invoice $invoice, InvoiceStatus|string $status): Invoice
    {
        $target = $status instanceof InvoiceStatus ? $status->value : $status;
        $current = $invoice->status->value;

        if (! in_array($target, self::ALLOWED_TRANSITIONS[$current], true)) {
            throw new \InvalidArgumentException(
                sprintf('Cannot transition invoice from [%s] to [%s].', $current, $target)
            );
        }

        $attributes = ['status' => $target];

        if ($target === InvoiceStatus::Sent->value && $invoice->sent_at === null) {
            $attributes['sent_at'] = now();
        }

        if ($target === InvoiceStatus::Paid->value) {
            $attributes['paid_at'] = now();
        }

        return DB::transaction(function () use ($invoice, $attributes): Invoice {
            $invoice->forceFill($attributes)->save();

            return $invoice->refresh();
        });
    }
}
