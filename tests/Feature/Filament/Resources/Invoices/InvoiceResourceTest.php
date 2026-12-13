<?php

declare(strict_types=1);

use App\Enums\InvoiceStatus;
use App\Filament\Resources\Invoices\Pages\CreateInvoice;
use App\Filament\Resources\Invoices\Pages\EditInvoice;
use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Filament\Resources\Invoices\RelationManagers\ItemsRelationManager;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/**
 * Ensure the given admin role exists.
 */
function invoiceAdminRole(string $role): void
{
    Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
}

it('redirects guests from the invoices admin page to the panel login', function (): void {
    $this->get('/admin/invoices')
        ->assertRedirect(route('filament.admin.auth.login'));
});

it('forbids non-admin users from the invoices admin page', function (): void {
    invoiceAdminRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');

    $this->actingAs($user)
        ->get('/admin/invoices')
        ->assertForbidden();
});

it('renders the invoices list with client and number details', function (): void {
    invoiceAdminRole('admin');
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $client = Client::factory()->create(['name' => 'Acme Corp']);
    Invoice::factory()->create([
        'client_id' => $client->getKey(),
        'invoice_number' => 'INV-2026-0042',
        'total_cents' => 28350,
    ]);

    $this->actingAs($admin)
        ->get('/admin/invoices')
        ->assertOk()
        ->assertSee('INV-2026-0042')
        ->assertSee('Acme Corp')
        ->assertSee('$283.50');
});

it('creates an invoice from the admin panel and tracks the creator', function (): void {
    invoiceAdminRole('admin');
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $client = Client::factory()->create();

    $this->actingAs($admin);

    Livewire::test(CreateInvoice::class)
        ->fillForm([
            'team_id' => $client->team_id,
            'client_id' => $client->getKey(),
            'invoice_number' => 'INV-2026-0100',
            'issue_date' => '2026-12-10',
            'due_date' => '2026-12-24',
            'subtotal_cents' => '100.00',
            'tax_cents' => '8.25',
            'total_cents' => '108.25',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $invoice = Invoice::query()->where('invoice_number', 'INV-2026-0100')->sole();

    expect($invoice->client_id)->toBe($client->getKey())
        ->and($invoice->created_by_id)->toBe($admin->getKey())
        ->and($invoice->status)->toBe(InvoiceStatus::Draft)
        ->and($invoice->subtotal_cents)->toBe(10000)
        ->and($invoice->tax_cents)->toBe(825)
        ->and($invoice->total_cents)->toBe(10825);
});

it('updates an invoice from the admin panel', function (): void {
    invoiceAdminRole('admin');
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $invoice = Invoice::factory()->create();

    $this->actingAs($admin);

    Livewire::test(EditInvoice::class, ['record' => $invoice->getKey()])
        ->fillForm([
            'invoice_number' => 'INV-2026-0200',
            'notes' => 'Adjusted manually',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $invoice->refresh();

    expect($invoice->invoice_number)->toBe('INV-2026-0200')
        ->and($invoice->notes)->toBe('Adjusted manually');
});

it('deletes an invoice from the admin panel', function (): void {
    invoiceAdminRole('admin');
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $invoice = Invoice::factory()->create();

    $this->actingAs($admin);

    Livewire::test(EditInvoice::class, ['record' => $invoice->getKey()])
        ->callAction('delete');

    $this->assertModelMissing($invoice);
});

it('renders existing items in the invoice items relation manager', function (): void {
    invoiceAdminRole('admin');
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $invoice = Invoice::factory()->create();
    InvoiceItem::factory()->create([
        'invoice_id' => $invoice->getKey(),
        'description' => 'Discovery workshop',
        'quantity_minutes' => 90,
        'unit_rate_cents' => 15000,
        'amount_cents' => 22500,
    ]);

    $this->actingAs($admin);

    Livewire::test(ItemsRelationManager::class, [
        'ownerRecord' => $invoice,
        'pageClass' => ListInvoices::class,
    ])
        ->assertCanSeeTableRecords([$invoice->items()->sole()])
        ->assertSee('Discovery workshop')
        ->assertSee('$150.00')
        ->assertSee('$225.00');
});

it('creates an invoice item from the relation manager', function (): void {
    invoiceAdminRole('admin');
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $invoice = Invoice::factory()->create();

    $this->actingAs($admin);

    Livewire::test(ItemsRelationManager::class, [
        'ownerRecord' => $invoice,
        'pageClass' => ListInvoices::class,
    ])
        ->callTableAction('create', null, [
            'description' => 'Implementation sprint',
            'quantity_minutes' => 45,
            'unit_rate_cents' => '125.50',
            'amount_cents' => '112.50',
        ])
        ->assertHasNoActionErrors();

    $item = $invoice->items()->sole();

    expect($item->description)->toBe('Implementation sprint')
        ->and($item->quantity_minutes)->toBe(45)
        ->and($item->unit_rate_cents)->toBe(12550)
        ->and($item->amount_cents)->toBe(11250);
});
