<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\TimeEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvoiceItem>
 */
class InvoiceItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantityMinutes = fake()->numberBetween(30, 480);
        $unitRateCents = 10000;

        return [
            'invoice_id' => Invoice::factory(),
            'time_entry_id' => null,
            'description' => fake()->sentence(3),
            'quantity_minutes' => $quantityMinutes,
            'unit_rate_cents' => $unitRateCents,
            'amount_cents' => (int) round(($quantityMinutes / 60) * $unitRateCents),
            'position' => 0,
        ];
    }

    /**
     * Indicate that the item was generated from the given time entry.
     */
    public function forTimeEntry(TimeEntry $timeEntry): static
    {
        $taskTitle = $timeEntry->task?->title;

        return $this->state(fn (array $attributes): array => [
            'time_entry_id' => $timeEntry->getKey(),
            'description' => $timeEntry->description ?? $taskTitle ?? 'Billable time',
            'quantity_minutes' => (int) round(((int) $timeEntry->duration_seconds) / 60),
        ]);
    }
}
