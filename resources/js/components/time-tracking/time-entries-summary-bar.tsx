import { Card } from '@/components/ui/card';
import { formatDurationHuman, formatWeekdayLabel } from '@/lib/time-tracking';
import type { TimeTrackingSummary } from '@/types/time-tracking';

type Props = {
    summary: TimeTrackingSummary;
};

/**
 * Weekly summary bar: total tracked time, billable share, and a per-day
 * breakdown of tracked seconds rendered as mini bars.
 */
export function TimeEntriesSummaryBar({ summary }: Props) {
    const billablePercentage =
        summary.total_seconds > 0
            ? Math.round(
                  (summary.billable_seconds / summary.total_seconds) * 100,
              )
            : 0;
    const maxDaySeconds = Math.max(
        1,
        ...summary.daily_breakdown.map((day) => day.total_seconds),
    );

    return (
        <Card className="gap-4 py-4" data-testid="time-entries-summary">
            <div className="flex flex-wrap items-center gap-x-8 gap-y-2 px-5">
                <div className="grid gap-0.5">
                    <span className="text-xs text-muted-foreground">
                        Tracked this week
                    </span>
                    <span className="text-lg font-semibold tabular-nums">
                        {formatDurationHuman(summary.total_seconds)}
                    </span>
                </div>
                <div className="grid gap-0.5">
                    <span className="text-xs text-muted-foreground">
                        Billable
                    </span>
                    <span className="text-lg font-semibold tabular-nums">
                        {formatDurationHuman(summary.billable_seconds)}
                        <span className="ml-1 text-xs font-normal text-muted-foreground">
                            ({billablePercentage}%)
                        </span>
                    </span>
                </div>
            </div>

            <div className="flex items-end gap-1 px-5">
                {summary.daily_breakdown.map((day) => (
                    <div
                        key={day.date}
                        className="flex flex-1 flex-col items-center gap-1"
                        title={`${formatWeekdayLabel(day.date)} — ${formatDurationHuman(day.total_seconds)} tracked`}
                        data-testid={`summary-day-${day.date}`}
                    >
                        <div className="flex h-12 w-full items-end rounded-sm bg-muted">
                            <div
                                className="w-full rounded-sm bg-emerald-500/70"
                                style={{
                                    height: `${Math.round((day.total_seconds / maxDaySeconds) * 100)}%`,
                                }}
                            />
                        </div>
                        <span className="text-[10px] text-muted-foreground">
                            {formatWeekdayLabel(day.date)}
                        </span>
                    </div>
                ))}
            </div>
        </Card>
    );
}
