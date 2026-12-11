<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Invoice
 */
class InvoiceResource extends JsonResource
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
            'invoice_number' => $this->invoice_number,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'team_id' => (int) $this->team_id,
            'client' => [
                'id' => (int) $this->client->getKey(),
                'name' => $this->client->name,
                'company_name' => $this->client->company_name,
            ],
            'project' => $this->project !== null ? [
                'id' => (int) $this->project->getKey(),
                'name' => $this->project->name,
                'key' => $this->project->key,
            ] : null,
            'issue_date' => $this->issue_date->toDateString(),
            'due_date' => $this->due_date->toDateString(),
            'tax_rate_bps' => (int) $this->tax_rate_bps,
            'subtotal_cents' => (int) $this->subtotal_cents,
            'tax_cents' => (int) $this->tax_cents,
            'total_cents' => (int) $this->total_cents,
            'notes' => $this->notes,
            'sent_at' => $this->sent_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'items' => InvoiceItemResource::collection($this->whenLoaded('items'))->resolve($request),
            'created_by' => [
                'id' => (int) $this->createdBy->getKey(),
                'name' => $this->createdBy->name,
            ],
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
