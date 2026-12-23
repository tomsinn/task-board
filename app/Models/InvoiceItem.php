<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\InvoiceItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $invoice_id
 * @property int|null $time_entry_id
 * @property string $description
 * @property int $quantity_minutes
 * @property int $unit_rate_cents
 * @property int $amount_cents
 * @property int $position
 * @property-read int $id
 * @property-read Carbon $created_at
 * @property-read Carbon $updated_at
 * @property-read Invoice $invoice
 * @property-read TimeEntry|null $timeEntry
 */
#[Fillable(['invoice_id', 'time_entry_id', 'description', 'quantity_minutes', 'unit_rate_cents', 'amount_cents', 'position'])]
class InvoiceItem extends Model
{
    /** @use HasFactory<InvoiceItemFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity_minutes' => 'integer',
            'unit_rate_cents' => 'integer',
            'amount_cents' => 'integer',
            'position' => 'integer',
        ];
    }

    /**
     * The invoice the line item belongs to.
     *
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * The time entry the line item was generated from, if any.
     *
     * @return BelongsTo<TimeEntry, $this>
     */
    public function timeEntry(): BelongsTo
    {
        return $this->belongsTo(TimeEntry::class);
    }
}
