import { describe, expect, it } from 'vite-plus/test';
import {
    centsToDollarsInput,
    dollarsToCents,
    estimateInvoicePreview,
    formatCents,
    formatInvoiceDate,
    percentToBps,
} from '@/lib/invoicing';
import type { UnbilledTimeEntry } from '@/types/invoicing';

function makeUnbilledEntry(
    overrides: Partial<UnbilledTimeEntry> = {},
): UnbilledTimeEntry {
    return {
        id: 1,
        description: null,
        started_at: '2026-12-08T09:00:00Z',
        ended_at: '2026-12-08T10:00:00Z',
        duration_seconds: 3600,
        quantity_minutes: 60,
        estimated_amount_cents: 0,
        project: { id: 1, name: 'Apollo', key: 'APP' },
        task: null,
        user: { id: 1, name: 'Tom' },
        ...overrides,
    };
}

describe('formatCents', () => {
    it('formats integer cents as a localized currency amount', () => {
        expect(formatCents(123456)).toBe('$1,234.56');
    });

    it('formats zero cents', () => {
        expect(formatCents(0)).toBe('$0.00');
    });

    it('formats sub-dollar amounts', () => {
        expect(formatCents(5)).toBe('$0.05');
    });

    it('honors an explicit currency code', () => {
        expect(formatCents(123456, 'EUR')).toContain('1,234.56');
    });
});

describe('dollarsToCents', () => {
    it('converts whole dollars', () => {
        expect(dollarsToCents('10')).toBe(1000);
    });

    it('converts cents precision amounts', () => {
        expect(dollarsToCents('12.34')).toBe(1234);
        expect(dollarsToCents('19.99')).toBe(1999);
    });

    it('rounds fractional cents to the nearest integer', () => {
        expect(dollarsToCents('19.999')).toBe(2000);
        expect(dollarsToCents('0.999')).toBe(100);
    });

    it('trims surrounding whitespace', () => {
        expect(dollarsToCents('  10  ')).toBe(1000);
    });

    it('accepts zero', () => {
        expect(dollarsToCents('0')).toBe(0);
    });

    it('returns null for empty or whitespace-only input', () => {
        expect(dollarsToCents('')).toBeNull();
        expect(dollarsToCents('   ')).toBeNull();
    });

    it('returns null for negative or non-numeric input', () => {
        expect(dollarsToCents('-5')).toBeNull();
        expect(dollarsToCents('abc')).toBeNull();
    });
});

describe('centsToDollarsInput', () => {
    it('converts cents to a two-decimal dollar string', () => {
        expect(centsToDollarsInput(12345)).toBe('123.45');
        expect(centsToDollarsInput(5)).toBe('0.05');
    });

    it('formats zero cents', () => {
        expect(centsToDollarsInput(0)).toBe('0.00');
    });

    it('renders null as an empty string', () => {
        expect(centsToDollarsInput(null)).toBe('');
    });
});

describe('percentToBps', () => {
    it('converts a percentage into basis points', () => {
        expect(percentToBps('8.25')).toBe(825);
        expect(percentToBps('12.5')).toBe(1250);
    });

    it('accepts the 0 and 100 boundaries', () => {
        expect(percentToBps('0')).toBe(0);
        expect(percentToBps('100')).toBe(10000);
    });

    it('rounds fractional basis points', () => {
        expect(percentToBps('8.256')).toBe(826);
    });

    it('returns null for empty input', () => {
        expect(percentToBps('')).toBeNull();
        expect(percentToBps('  ')).toBeNull();
    });

    it('returns null for out-of-range or non-numeric input', () => {
        expect(percentToBps('-1')).toBeNull();
        expect(percentToBps('101')).toBeNull();
        expect(percentToBps('abc')).toBeNull();
    });
});

describe('formatInvoiceDate', () => {
    it('formats an ISO date as a short localized label', () => {
        expect(formatInvoiceDate('2026-12-11')).toBe('Dec 11, 2026');
    });

    it('returns unparseable input unchanged', () => {
        expect(formatInvoiceDate('not-a-date')).toBe('not-a-date');
    });
});

describe('estimateInvoicePreview', () => {
    it('returns all-zero totals for an empty entry list', () => {
        expect(estimateInvoicePreview([], null, 0)).toEqual({
            totalMinutes: 0,
            subtotalCents: 0,
            taxCents: 0,
            totalCents: 0,
        });
    });

    it('computes subtotal from whole hours at the given rate', () => {
        expect(estimateInvoicePreview([makeUnbilledEntry()], 10000, 0)).toEqual(
            {
                totalMinutes: 60,
                subtotalCents: 10000,
                taxCents: 0,
                totalCents: 10000,
            },
        );
    });

    it('rounds each entry to whole cents independently', () => {
        // 60s at 100 cents/hour rounds to 2 cents per entry, so two entries
        // yield 4 cents rather than rounding the aggregated 120s (3 cents).
        const preview = estimateInvoicePreview(
            [
                makeUnbilledEntry({ id: 1, duration_seconds: 60 }),
                makeUnbilledEntry({ id: 2, duration_seconds: 60 }),
            ],
            100,
            0,
        );

        expect(preview.totalMinutes).toBe(2);
        expect(preview.subtotalCents).toBe(4);
    });

    it('skips entries that round down to zero minutes', () => {
        const preview = estimateInvoicePreview(
            [makeUnbilledEntry({ duration_seconds: 20 })],
            10000,
            0,
        );

        expect(preview.totalMinutes).toBe(0);
        expect(preview.subtotalCents).toBe(0);
    });

    it('computes tax in basis points and the grand total', () => {
        const preview = estimateInvoicePreview(
            [
                makeUnbilledEntry({ id: 1, duration_seconds: 1800 }),
                makeUnbilledEntry({
                    id: 2,
                    duration_seconds: 3600,
                    project: { id: 2, name: 'Zephyr', key: 'ZEP' },
                }),
            ],
            10000,
            1250,
        );

        // Subtotal: 30 min => 5000, 60 min => 10000.
        expect(preview.subtotalCents).toBe(15000);
        expect(preview.taxCents).toBe(1875);
        expect(preview.totalCents).toBe(16875);
    });

    it('rounds fractional tax cents', () => {
        // 30 min at 2100 cents/hour => 1050 subtotal; 5% tax => round(52.5).
        const preview = estimateInvoicePreview(
            [makeUnbilledEntry({ duration_seconds: 1800 })],
            2100,
            500,
        );

        expect(preview.subtotalCents).toBe(1050);
        expect(preview.taxCents).toBe(53);
        expect(preview.totalCents).toBe(1103);
    });

    it('prefers an explicit rate override over context rates', () => {
        const preview = estimateInvoicePreview([makeUnbilledEntry()], 5000, 0, {
            selectedProjectId: 1,
            projectRateCents: 8000,
        });

        expect(preview.subtotalCents).toBe(5000);
    });

    it('falls back to the project rate when no override is given', () => {
        const preview = estimateInvoicePreview(
            [
                makeUnbilledEntry({ id: 1 }),
                makeUnbilledEntry({
                    id: 2,
                    project: { id: 2, name: 'Zephyr', key: 'ZEP' },
                }),
            ],
            null,
            0,
            {
                selectedProjectId: 1,
                projectRateCents: 8000,
                clientRateCents: 4000,
            },
        );

        expect(preview.subtotalCents).toBe(16000);
    });

    it('falls back to the client default rate without a project rate', () => {
        const preview = estimateInvoicePreview([makeUnbilledEntry()], null, 0, {
            selectedProjectId: 1,
            projectRateCents: null,
            clientRateCents: 4000,
        });

        expect(preview.subtotalCents).toBe(4000);
    });

    it('treats a missing rate context as a zero rate', () => {
        const preview = estimateInvoicePreview([makeUnbilledEntry()], null, 0);

        expect(preview.totalMinutes).toBe(60);
        expect(preview.subtotalCents).toBe(0);
    });
});
