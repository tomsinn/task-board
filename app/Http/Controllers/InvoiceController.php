<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Invoicing\BuildInvoicingPropsAction;
use App\Actions\Invoicing\DeleteDraftInvoiceAction;
use App\Actions\Invoicing\GenerateInvoiceFromTimeEntriesAction;
use App\Actions\Invoicing\RenderInvoicePdfAction;
use App\Actions\Invoicing\SendInvoiceEmailAction;
use App\Actions\Invoicing\TransitionInvoiceStatusAction;
use App\Enums\InvoiceStatus;
use App\Http\Requests\Invoicing\GenerateInvoiceRequest;
use App\Http\Requests\Invoicing\InvoicesIndexRequest;
use App\Http\Requests\Invoicing\SendInvoiceEmailRequest;
use App\Http\Requests\Invoicing\UpdateInvoiceStatusRequest;
use App\Http\Resources\InvoiceResource;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Team;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class InvoiceController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display the invoicing overview with clients, unbilled time, and invoices.
     */
    public function index(InvoicesIndexRequest $request, BuildInvoicingPropsAction $buildInvoicingProps): Response
    {
        $this->authorize('viewAny', Invoice::class);

        $validated = $request->validated();

        return Inertia::render(
            'invoices/index',
            $buildInvoicingProps->execute(
                $request->user(),
                isset($validated['team_id']) ? (int) $validated['team_id'] : null,
                isset($validated['status']) ? (string) $validated['status'] : null,
                isset($validated['week']) ? (string) $validated['week'] : null,
            ),
        );
    }

    /**
     * Display a single invoice.
     */
    public function show(Request $request, Invoice $invoice): Response
    {
        $this->authorize('view', $invoice);

        return Inertia::render('invoices/show', [
            'invoice' => (new InvoiceResource($invoice->load(['items', 'client', 'project', 'createdBy'])))->resolve($request),
        ]);
    }

    /**
     * Download the invoice as a PDF document.
     */
    public function downloadPdf(Invoice $invoice, RenderInvoicePdfAction $renderPdf): HttpResponse
    {
        $this->authorize('view', $invoice);

        return $renderPdf->execute($invoice)->download(
            sprintf('invoice-%s.pdf', $invoice->invoice_number),
        );
    }

    /**
     * Queue the invoice email to the client (or a custom recipient).
     */
    public function sendEmail(SendInvoiceEmailRequest $request, Invoice $invoice, SendInvoiceEmailAction $sendEmail): RedirectResponse
    {
        $this->authorize('updateStatus', $invoice);

        $sendEmail->execute(
            $invoice,
            $request->validated()['email'] ?? null,
            $request->validated()['message'] ?? null,
        );

        return back()->with('success', sprintf('Invoice %s queued for delivery.', $invoice->invoice_number));
    }

    /**
     * Generate a draft invoice from the selected unbilled time entries.
     */
    public function generate(GenerateInvoiceRequest $request, GenerateInvoiceFromTimeEntriesAction $generateInvoice): RedirectResponse
    {
        $team = Team::findOrFail($request->integer('team_id'));
        $client = Client::findOrFail($request->integer('client_id'));

        $this->authorize('create', [Invoice::class, $team]);

        $invoice = $generateInvoice->execute(
            $request->user(),
            $team,
            $client,
            $request->validated()['time_entry_ids'],
            $request->validated(),
        );

        return back()->with('success', sprintf('Invoice %s generated.', $invoice->invoice_number));
    }

    /**
     * Transition the given invoice to a new status.
     */
    public function updateStatus(UpdateInvoiceStatusRequest $request, Invoice $invoice, TransitionInvoiceStatusAction $transitionStatus): RedirectResponse
    {
        $this->authorize('updateStatus', $invoice);

        $transitionStatus->execute($invoice, InvoiceStatus::from($request->string('status')->toString()));

        return back();
    }

    /**
     * Delete the given draft invoice, returning its time entries to the unbilled pool.
     */
    public function destroy(Invoice $invoice, DeleteDraftInvoiceAction $deleteDraftInvoice): RedirectResponse
    {
        $this->authorize('delete', $invoice);

        $deleteDraftInvoice->execute($invoice);

        return to_route('invoices.index');
    }
}
