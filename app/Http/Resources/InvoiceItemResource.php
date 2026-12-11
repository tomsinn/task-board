<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\InvoiceItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin InvoiceItem
 */
class InvoiceItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->getKey(),
            'time_entry_id' => $this->time_entry_id !== null ? (int) $this->time_entry_id : null,
            'description' => $this->description,
            'quantity_minutes' => (int) $this->quantity_minutes,
            'unit_rate_cents' => (int) $this->unit_rate_cents,
            'amount_cents' => (int) $this->amount_cents,
            'position' => (int) $this->position,
        ];
    }
}
