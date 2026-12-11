<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\InvoiceStatus;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'client_id' => Client::factory(),
            'project_id' => null,
            'created_by_id' => User::factory(),
            'invoice_number' => sprintf('INV-%d-%04d', now()->year, fake()->unique()->numberBetween(1, 999999)),
            'status' => InvoiceStatus::Draft,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(14)->toDateString(),
            'tax_rate_bps' => 0,
            'subtotal_cents' => 0,
            'tax_cents' => 0,
            'total_cents' => 0,
            'notes' => null,
            'sent_at' => null,
            'paid_at' => null,
        ];
    }

    /**
     * Indicate that the invoice has the given status.
     */
    public function withStatus(InvoiceStatus $status): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => $status,
            'sent_at' => in_array($status, [InvoiceStatus::Sent, InvoiceStatus::Paid], true) ? now() : null,
            'paid_at' => $status === InvoiceStatus::Paid ? now() : null,
        ]);
    }

    /**
     * Indicate that the invoice has been sent.
     */
    public function sent(): static
    {
        return $this->withStatus(InvoiceStatus::Sent);
    }

    /**
     * Indicate that the invoice has been paid.
     */
    public function paid(): static
    {
        return $this->withStatus(InvoiceStatus::Paid);
    }

    /**
     * Indicate that the invoice has been voided.
     */
    public function voided(): static
    {
        return $this->withStatus(InvoiceStatus::Void);
    }
}
