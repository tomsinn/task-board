import type {
    InvoicePreview,
    InvoicePreviewRateContext,
    UnbilledTimeEntry,
} from '@/types/invoicing';

/**
 * Format integer cents as a localized currency amount, e.g. 123456 => "$1,234.56".
 */
export function formatCents(cents: number, currency = 'USD'): string {
    return new Intl.NumberFormat(undefined, {
        style: 'currency',
        currency,
    }).format(cents / 100);
}

/**
 * Convert a dollar amount typed by the user into integer cents.
 * Returns null for empty input; NaN/negative input yields NaN-free null.
 */
export function dollarsToCents(input: string): number | null {
    const trimmed = input.trim();

    if (trimmed === '') {
        return null;
    }

    const dollars = Number(trimmed);

    if (!Number.isFinite(dollars) || dollars < 0) {
        return null;
    }

    return Math.round(dollars * 100);
}

/**
 * Convert integer cents into the dollar string used by rate inputs,
 * e.g. 12345 => "123.45". Null renders an empty string.
 */
export function centsToDollarsInput(cents: number | null): string {
    if (cents === null) {
        return '';
    }

    return (cents / 100).toFixed(2);
}

/**
 * Convert basis points into the percentage string used by tax inputs,
 * e.g. 500 => "5", 250 => "2.5".
 */
export function bpsToPercentInput(bps: number): string {
    return String(Number((bps / 100).toFixed(2)));
}

/**
 * Convert a percentage typed by the user into basis points.
 * Returns null for empty input; values outside 0-100 yield null.
 */
export function percentToBps(input: string): number | null {
    const trimmed = input.trim();

    if (trimmed === '') {
        return null;
    }

    const percent = Number(trimmed);

    if (!Number.isFinite(percent) || percent < 0 || percent > 100) {
        return null;
    }

    return Math.round(percent * 100);
}

/**
 * Format an ISO date (e.g. "2026-12-11") as a short localized label,
 * e.g. "Dec 11, 2026".
 */
export function formatInvoiceDate(isoDate: string): string {
    const parsed = new Date(`${isoDate}T00:00:00`);

    if (Number.isNaN(parsed.getTime())) {
        return isoDate;
    }

    return parsed.toLocaleDateString(undefined, {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
}

/**
 * Estimate invoice totals for the given unbilled entries, mirroring the
 * server-side math of GenerateInvoiceFromTimeEntriesAction and
 * RecalculateInvoiceTotalsAction exactly:
 *
 * - per item: round((minutes / 60) * rate) whole cents
 * - tax: round(subtotal * bps / 10000)
 *
 * Rate resolution mirrors the server: an explicit override wins; otherwise
 * the selected project's rate applies to entries on that project, falling
 * back to the project rate (or the client default) for everything else.
 */
export function estimateInvoicePreview(
    entries: UnbilledTimeEntry[],
    rateCents: number | null,
    taxRateBps: number,
    context: InvoicePreviewRateContext = {},
): InvoicePreview {
    const {
        selectedProjectId = null,
        projectRateCents = null,
        clientRateCents = null,
    } = context;

    const fallbackRate = projectRateCents ?? clientRateCents ?? 0;

    let totalMinutes = 0;
    let subtotalCents = 0;

    for (const entry of entries) {
        const minutes = Math.round(entry.duration_seconds / 60);

        if (minutes <= 0) {
            continue;
        }

        const rate =
            rateCents ??
            (entry.project.id === selectedProjectId && projectRateCents !== null
                ? projectRateCents
                : fallbackRate);

        totalMinutes += minutes;
        subtotalCents += Math.round((minutes / 60) * rate);
    }

    const taxCents = Math.round((subtotalCents * taxRateBps) / 10_000);

    return {
        totalMinutes,
        subtotalCents,
        taxCents,
        totalCents: subtotalCents + taxCents,
    };
}
