import { Pencil, Trash2 } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { usePermission } from '@/hooks/use-permission';
import { formatDurationHuman, formatTimeOfDay } from '@/lib/time-tracking';
import type { TimeEntry } from '@/types/time-tracking';

type Props = {
    entry: TimeEntry;
    onEdit: (entry: TimeEntry) => void;
    onDelete: (entryId: number) => void;
};

/**
 * A single row in the time entry timeline: project badge, task title or
 * description, billable marker, duration, start time, and actions.
 * Edit/delete actions are gated on the matching time-entries permissions.
 */
export function TimeEntryRow({ entry, onEdit, onDelete }: Props) {
    const { can } = usePermission();
    const canEditEntry = can('time-entries.update');
    const canDeleteEntry = can('time-entries.delete');
    return (
        <div
            className="flex items-center gap-3 py-2.5"
            data-testid={`time-entry-row-${entry.id}`}
        >
            <Badge variant="secondary" className="shrink-0">
                {entry.project.key}
            </Badge>

            <div className="min-w-0 flex-1">
                <p className="truncate text-sm font-medium">
                    {entry.task?.title ?? entry.description ?? 'Time entry'}
                </p>
                {entry.task !== null && entry.description !== null && (
                    <p className="truncate text-xs text-muted-foreground">
                        {entry.description}
                    </p>
                )}
            </div>

            {entry.is_billable && (
                <Badge
                    variant="outline"
                    className="hidden shrink-0 sm:inline-flex"
                >
                    Billable
                </Badge>
            )}

            <span className="hidden shrink-0 text-xs text-muted-foreground md:inline">
                {entry.ended_at !== null
                    ? `${formatTimeOfDay(entry.started_at)} \u2013 ${formatTimeOfDay(entry.ended_at)}`
                    : formatTimeOfDay(entry.started_at)}
            </span>

            <span className="shrink-0 font-mono text-sm tabular-nums">
                {formatDurationHuman(entry.duration_seconds)}
            </span>

            {(canEditEntry || canDeleteEntry) && (
                <div className="flex shrink-0 items-center">
                    {canEditEntry && (
                        <Button
                            variant="ghost"
                            size="icon"
                            className="size-8"
                            onClick={() => onEdit(entry)}
                            aria-label="Edit time entry"
                            data-testid={`time-entry-edit-${entry.id}`}
                        >
                            <Pencil className="size-3.5" />
                        </Button>
                    )}
                    {canDeleteEntry && (
                        <Button
                            variant="ghost"
                            size="icon"
                            className="size-8 text-muted-foreground hover:text-destructive"
                            onClick={() => onDelete(entry.id)}
                            aria-label="Delete time entry"
                            data-testid={`time-entry-delete-${entry.id}`}
                        >
                            <Trash2 className="size-3.5" />
                        </Button>
                    )}
                </div>
            )}
        </div>
    );
}
