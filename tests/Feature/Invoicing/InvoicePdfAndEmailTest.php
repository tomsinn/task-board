<?php

declare(strict_types=1);

use App\Enums\InvoiceStatus;
use App\Mail\InvoiceMail;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    seedWorkspacePermissions();
});

/**
 * Create a team with a client that has a known email and a draft invoice
 * with one line item, attaching the given users to the team.
 *
 * @return array{team: Team, client: Client, invoice: Invoice}
 */
function invoiceDeliveryContext(User ...$members): array
{
    $team = Team::factory()->create();

    if ($members !== []) {
        $team->users()->attach(collect($members)->pluck('id'));
    }

    $client = Client::factory()->create([
        'team_id' => $team->getKey(),
        'email' => 'billing@example.com',
    ]);

    $invoice = Invoice::factory()->create([
        'team_id' => $team->getKey(),
        'client_id' => $client->getKey(),
    ]);

    InvoiceItem::factory()->create(['invoice_id' => $invoice->getKey()]);

    return ['team' => $team, 'client' => $client, 'invoice' => $invoice];
}

test('a user who can view invoices can download the invoice PDF', function (): void {
    $user = createUserWithRole('admin');
    $context = invoiceDeliveryContext($user);
    $invoice = $context['invoice'];

    $response = $this->actingAs($user)->get(route('invoices.pdf', $invoice));

    $response->assertOk();

    expect($response->headers->get('Content-Type'))->toContain('application/pdf')
        ->and(str_starts_with((string) $response->getContent(), '%PDF-'))->toBeTrue()
        ->and((string) $response->headers->get('Content-Disposition'))->toContain('attachment');
});

test('a user without invoicing access cannot download the invoice PDF', function (): void {
    $user = createUserWithRole('viewer');
    $context = invoiceDeliveryContext($user);

    $this->actingAs($user)
        ->get(route('invoices.pdf', $context['invoice']))
        ->assertForbidden();
});

test('sending the invoice email queues the mailable and marks a draft invoice as sent', function (): void {
    Mail::fake();

    $user = createUserWithRole('admin');
    $context = invoiceDeliveryContext($user);
    $invoice = $context['invoice'];

    $this->actingAs($user)
        ->from(route('invoices.show', $invoice))
        ->post(route('invoices.email.send', $invoice))
        ->assertRedirect(route('invoices.show', $invoice));

    Mail::assertQueued(InvoiceMail::class, fn (InvoiceMail $mail): bool => $mail->hasTo('billing@example.com'));

    expect($invoice->refresh()->status)->toBe(InvoiceStatus::Sent)
        ->and($invoice->sent_at)->not->toBeNull();
});

test('a custom recipient and message override the client defaults', function (): void {
    Mail::fake();

    $user = createUserWithRole('admin');
    $context = invoiceDeliveryContext($user);

    $this->actingAs($user)->post(route('invoices.email.send', $context['invoice']), [
        'email' => 'accounts@custom.example',
        'message' => 'Please find the invoice attached.',
    ])->assertRedirect();

    Mail::assertQueued(InvoiceMail::class, function (InvoiceMail $mail): bool {
        return $mail->hasTo('accounts@custom.example')
            && $mail->customMessage === 'Please find the invoice attached.';
    });
});

test('sending fails with a validation error when no recipient address exists', function (): void {
    Mail::fake();

    $user = createUserWithRole('admin');
    $context = invoiceDeliveryContext($user);
    $invoice = $context['invoice'];

    $context['client']->forceFill(['email' => null])->save();

    $this->actingAs($user)
        ->post(route('invoices.email.send', $invoice))
        ->assertSessionHasErrors('email');

    Mail::assertNothingQueued();

    expect($invoice->refresh()->status)->toBe(InvoiceStatus::Draft);
});

test('the send email request validates the recipient format', function (): void {
    Mail::fake();

    $user = createUserWithRole('admin');
    $context = invoiceDeliveryContext($user);

    $this->actingAs($user)
        ->post(route('invoices.email.send', $context['invoice']), ['email' => 'not-an-email'])
        ->assertSessionHasErrors('email');

    Mail::assertNothingQueued();
});

test('a user without update rights cannot send the invoice email', function (): void {
    Mail::fake();

    $user = createUserWithRole('viewer');
    $context = invoiceDeliveryContext($user);
    $invoice = $context['invoice'];

    $this->actingAs($user)
        ->post(route('invoices.email.send', $invoice))
        ->assertForbidden();

    Mail::assertNothingQueued();

    expect($invoice->refresh()->status)->toBe(InvoiceStatus::Draft);
});

test('resending a sent invoice queues the email without another transition', function (): void {
    Mail::fake();

    $user = createUserWithRole('admin');
    $context = invoiceDeliveryContext($user);

    $invoice = Invoice::factory()->sent()->create([
        'team_id' => $context['team']->getKey(),
        'client_id' => $context['client']->getKey(),
    ]);

    $this->actingAs($user)
        ->post(route('invoices.email.send', $invoice))
        ->assertRedirect();

    Mail::assertQueued(InvoiceMail::class, fn (InvoiceMail $mail): bool => $mail->hasTo('billing@example.com'));

    expect($invoice->refresh()->status)->toBe(InvoiceStatus::Sent);
});
