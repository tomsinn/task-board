import { Card } from '@/components/ui/card';
import { TimeEntryRow } from '@/components/time-tracking/time-entry-row';
import { formatDayLabel, formatDurationHuman } from '@/lib/time-tracking';
import type { TimeEntry, TimeEntryDayGroup } from '@/types/time-tracking';

type Props = {
    group: TimeEntryDayGroup;
    onEdit: (entry: TimeEntry) => void;
    onDelete: (entryId: number) => void;
};

/**
 * A card holding all time entries tracked on one calendar day, with the
 * day total in the header.
 */
export function TimeEntryDayGroupCard({ group, onEdit, onDelete }: Props) {
    return (
        <Card
            className="gap-3 py-4"
            data-testid={`time-entry-day-${group.date}`}
        >
            <div className="flex items-center justify-between px-5">
                <h3 className="text-sm font-semibold">
                    {formatDayLabel(group.date)}
                </h3>
                <span className="text-sm text-muted-foreground">
                    {formatDurationHuman(group.total_seconds)}
                </span>
            </div>

            <div className="divide-y px-5">
                {group.entries.map((entry) => (
                    <TimeEntryRow
                        key={entry.id}
                        entry={entry}
                        onEdit={onEdit}
                        onDelete={onDelete}
                    />
                ))}
            </div>
        </Card>
    );
}
