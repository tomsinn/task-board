import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { formatCents, formatInvoiceDate } from '@/lib/invoicing';
import { formatDurationHuman } from '@/lib/time-tracking';
import type { InvoicePreview, UnbilledTimeEntry } from '@/types/invoicing';

type Props = {
    entries: UnbilledTimeEntry[];
    selectedEntryIds: number[];
    onToggleEntry: (entryId: number) => void;
    onToggleAllEntries: () => void;
    error: string | null;
    preview: InvoicePreview;
};

/**
 * Unbilled time-entry selection for the invoice generator: a "select all"
 * shortcut, the scrollable checkbox list with its selection error, and the
 * live totals summary bar (total time, subtotal, tax, grand total) computed
 * client-side from the selected entries.
 */
export function InvoiceUnbilledEntriesPicker({
    entries,
    selectedEntryIds,
    onToggleEntry,
    onToggleAllEntries,
    error,
    preview,
}: Props) {
    return (
        <div className="grid gap-4">
            <div className="grid gap-1.5">
                <div className="flex items-center justify-between">
                    <Label>Unbilled time entries</Label>
                    {entries.length > 0 && (
                        <label className="flex cursor-pointer items-center gap-2 text-xs text-muted-foreground">
                            <Checkbox
                                checked={
                                    selectedEntryIds.length === entries.length
                                }
                                onCheckedChange={() => onToggleAllEntries()}
                            />
                            Select all ({entries.length})
                        </label>
                    )}
                </div>

                {entries.length === 0 ? (
                    <p className="rounded-md border px-3 py-4 text-center text-sm text-muted-foreground">
                        No unbilled time entries available.
                    </p>
                ) : (
                    <div
                        className="grid max-h-56 gap-0 overflow-y-auto rounded-md border"
                        data-testid="generator-entries"
                    >
                        {entries.map((entry) => (
                            <label
                                key={entry.id}
                                className="flex cursor-pointer items-center gap-3 border-b px-3 py-2 last:border-b-0 hover:bg-muted/50"
                            >
                                <Checkbox
                                    checked={selectedEntryIds.includes(
                                        entry.id,
                                    )}
                                    onCheckedChange={() =>
                                        onToggleEntry(entry.id)
                                    }
                                />
                                <span className="grid min-w-0 flex-1 gap-0.5">
                                    <span className="truncate text-sm">
                                        {entry.description ??
                                            entry.task?.title ??
                                            'Time entry'}
                                    </span>
                                    <span className="truncate text-xs text-muted-foreground">
                                        {formatInvoiceDate(entry.started_at)} ·{' '}
                                        {entry.project.key} · {entry.user.name}
                                    </span>
                                </span>
                                <span className="shrink-0 text-right text-xs tabular-nums">
                                    {formatDurationHuman(
                                        entry.duration_seconds,
                                    )}
                                    <span className="block text-muted-foreground">
                                        {formatCents(
                                            entry.estimated_amount_cents,
                                        )}
                                    </span>
                                </span>
                            </label>
                        ))}
                    </div>
                )}
                {error !== null && (
                    <p className="text-xs text-destructive">{error}</p>
                )}
            </div>

            <div className="grid gap-1 rounded-md border bg-muted/40 px-3 py-2 text-sm">
                <div className="flex justify-between">
                    <span className="text-muted-foreground">Total time</span>
                    <span className="tabular-nums">
                        {formatDurationHuman(preview.totalMinutes * 60)}
                    </span>
                </div>
                <div className="flex justify-between">
                    <span className="text-muted-foreground">Subtotal</span>
                    <span className="tabular-nums">
                        {formatCents(preview.subtotalCents)}
                    </span>
                </div>
                <div className="flex justify-between">
                    <span className="text-muted-foreground">Tax</span>
                    <span className="tabular-nums">
                        {formatCents(preview.taxCents)}
                    </span>
                </div>
                <div
                    className="flex justify-between font-semibold"
                    data-testid="generator-preview-total"
                >
                    <span>Total</span>
                    <span className="tabular-nums">
                        {formatCents(preview.totalCents)}
                    </span>
                </div>
            </div>
        </div>
    );
}
