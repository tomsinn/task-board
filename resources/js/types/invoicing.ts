import type { PageProps } from '@/types';

/**
 * Invoice lifecycle status, mirroring App\Enums\InvoiceStatus.
 */
export type InvoiceStatus = 'draft' | 'sent' | 'paid' | 'void';

/**
 * A client, serialized by ClientResource.
 */
export type Client = {
    id: number;
    team_id: number;
    name: string;
    email: string | null;
    company_name: string | null;
    address: string | null;
    default_hourly_rate_cents: number;
    currency: string;
    notes: string | null;
    created_at: string | null;
};

/**
 * The client summary embedded in an invoice payload.
 */
export type InvoiceClientSummary = {
    id: number;
    name: string;
    company_name: string | null;
};

/**
 * The project summary embedded in an invoice payload.
 */
export type InvoiceProjectSummary = {
    id: number;
    name: string;
    key: string;
};

/**
 * A single invoice line item, serialized by InvoiceItemResource.
 */
export type InvoiceItem = {
    id: number;
    time_entry_id: number | null;
    description: string | null;
    quantity_minutes: number;
    unit_rate_cents: number;
    amount_cents: number;
    position: number;
};

/**
 * An invoice, serialized by InvoiceResource.
 */
export type Invoice = {
    id: number;
    invoice_number: string;
    status: InvoiceStatus;
    status_label: string;
    team_id: number;
    client: InvoiceClientSummary;
    project: InvoiceProjectSummary | null;
    issue_date: string;
    due_date: string;
    tax_rate_bps: number;
    subtotal_cents: number;
    tax_cents: number;
    total_cents: number;
    notes: string | null;
    sent_at: string | null;
    paid_at: string | null;
    items: InvoiceItem[];
    created_by: {
        id: number;
        name: string;
    };
    created_at: string | null;
};

/**
 * An unbilled, completed time entry offered up for invoicing, mirroring the
 * `unbilled_entries` payload of BuildInvoicingPropsAction.
 */
export type UnbilledTimeEntry = {
    id: number;
    description: string | null;
    started_at: string;
    ended_at: string | null;
    duration_seconds: number;
    quantity_minutes: number;
    estimated_amount_cents: number;
    project: {
        id: number;
        name: string;
        key: string;
    };
    task: {
        id: number;
        title: string;
    } | null;
    user: {
        id: number;
        name: string;
    };
};

/**
 * A project option from the invoicing overview, used for project selection
 * and hourly-rate resolution in the generator preview.
 */
export type InvoicingProjectOption = {
    id: number;
    name: string;
    key: string;
    client_id: number | null;
    hourly_rate_cents: number | null;
};

/**
 * Aggregate unbilled time totals, mirroring `unbilled_totals`.
 */
export type InvoicingSummary = {
    minutes: number;
    estimated_amount_cents: number;
};

/**
 * Active filters on the invoicing overview.
 */
export type InvoicingFilters = {
    team_id: number | null;
    status: InvoiceStatus | null;
};

/**
 * Props for the invoicing overview page.
 */
export type InvoicingIndexProps = PageProps & {
    clients: Client[];
    projects: InvoicingProjectOption[];
    unbilled_entries: UnbilledTimeEntry[];
    unbilled_totals: InvoicingSummary;
    invoices: Invoice[];
    week_start: string | null;
    week_end: string | null;
    filters: InvoicingFilters;
};

/**
 * Props for the single invoice page.
 */
export type InvoiceShowProps = PageProps & {
    invoice: Invoice;
};

/**
 * Props for the clients directory page.
 */
export type ClientsIndexProps = PageProps & {
    clients: Client[];
};

/**
 * Live preview totals for the invoice generator dialog.
 */
export type InvoicePreview = {
    totalMinutes: number;
    subtotalCents: number;
    taxCents: number;
    totalCents: number;
};

/**
 * Context for rate resolution in the generator preview, mirroring the
 * server-side fallback chain of GenerateInvoiceFromTimeEntriesAction.
 */
export type InvoicePreviewRateContext = {
    selectedProjectId?: number | null;
    projectRateCents?: number | null;
    clientRateCents?: number | null;
};

/**
 * Payload accepted by `POST /invoices/generate`.
 */
export type GenerateInvoicePayload = {
    team_id: number;
    client_id: number;
    project_id: number | null;
    issue_date: string;
    due_date: string;
    tax_rate_bps: number | null;
    hourly_rate_cents: number | null;
    time_entry_ids: number[];
    notes: string | null;
};

/**
 * Form values behind the client create/edit dialog.
 */
export type ClientFormValues = {
    team_id: string;
    name: string;
    company_name: string;
    email: string;
    address: string;
    rate_dollars: string;
    currency: string;
    notes: string;
};

/**
 * Form values behind the invoice generator dialog.
 */
export type InvoiceGeneratorFormValues = {
    client_id: string;
    project_id: string;
    issue_date: string;
    due_date: string;
    tax_percent: string;
    rate_dollars: string;
    notes: string;
};

/**
 * Payload accepted by `POST /invoices/{invoice}/email`.
 */
export type SendInvoiceEmailPayload = {
    email: string | null;
    message: string | null;
};
