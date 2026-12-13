<?php

declare(strict_types=1);

use App\Actions\Invoicing\TransitionInvoiceStatusAction;
use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('exposes the invoice status values', function (): void {
    expect(array_map(fn (InvoiceStatus $status): string => $status->value, InvoiceStatus::cases()))
        ->toBe(['draft', 'sent', 'paid', 'void']);
});

test('labels each invoice status', function (InvoiceStatus $status, string $label): void {
    expect($status->label())->toBe($label);
})->with([
    'draft' => [InvoiceStatus::Draft, 'Draft'],
    'sent' => [InvoiceStatus::Sent, 'Sent'],
    'paid' => [InvoiceStatus::Paid, 'Paid'],
    'void' => [InvoiceStatus::Void, 'Void'],
]);

test('allows the documented invoice status transitions', function (string $from, string $to): void {
    $invoice = Invoice::factory()->withStatus(InvoiceStatus::from($from))->create();

    $invoice = app(TransitionInvoiceStatusAction::class)->execute($invoice, $to);

    expect($invoice->status)->toBe(InvoiceStatus::from($to));
})->with([
    'draft to sent' => ['draft', 'sent'],
    'draft to void' => ['draft', 'void'],
    'sent to paid' => ['sent', 'paid'],
    'sent to void' => ['sent', 'void'],
]);

test('rejects invoice status transitions that are not allowed', function (string $from, string $to): void {
    $invoice = Invoice::factory()->withStatus(InvoiceStatus::from($from))->create();

    expect(fn () => app(TransitionInvoiceStatusAction::class)->execute($invoice, $to))
        ->toThrow(InvalidArgumentException::class);

    expect($invoice->refresh()->status)->toBe(InvoiceStatus::from($from));
})->with([
    'paid to draft' => ['paid', 'draft'],
    'void to sent' => ['void', 'sent'],
    'draft to paid' => ['draft', 'paid'],
    'paid to sent' => ['paid', 'sent'],
]);

test('stamps sent_at when moving a draft invoice to sent', function (): void {
    $invoice = Invoice::factory()->create();

    $this->travelTo('2026-12-01 10:00:00');

    $invoice = app(TransitionInvoiceStatusAction::class)->execute($invoice, InvoiceStatus::Sent);

    expect($invoice->status)->toBe(InvoiceStatus::Sent)
        ->and($invoice->sent_at?->toDateTimeString())->toBe('2026-12-01 10:00:00');
});

test('stamps paid_at when moving a sent invoice to paid', function (): void {
    $invoice = Invoice::factory()->sent()->create();

    $this->travelTo('2026-12-08 15:30:00');

    $invoice = app(TransitionInvoiceStatusAction::class)->execute($invoice, InvoiceStatus::Paid);

    expect($invoice->status)->toBe(InvoiceStatus::Paid)
        ->and($invoice->paid_at?->toDateTimeString())->toBe('2026-12-08 15:30:00');
});
