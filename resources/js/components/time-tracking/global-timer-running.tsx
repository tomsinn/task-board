import { Square } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import type { TimeEntry } from '@/types/time-tracking';

type Props = {
    entry: TimeEntry;
    formattedElapsed: string;
    isStopping?: boolean;
    onStop?: () => void;
};

/**
 * Compact running-timer pill: pulsing indicator, project badge, task or
 * description, live clock, and an optional stop button (omitted when the
 * user cannot update time entries).
 */
export function GlobalTimerRunning({
    entry,
    formattedElapsed,
    isStopping = false,
    onStop,
}: Props) {
    const label = entry.task?.title ?? entry.description ?? 'Time entry';

    return (
        <div
            className="flex items-center gap-2 rounded-full border bg-background px-3 py-1.5 shadow-sm"
            data-testid="global-timer-running"
        >
            <span className="relative flex size-2 shrink-0">
                <span className="absolute inline-flex size-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                <span className="relative inline-flex size-2 rounded-full bg-emerald-500"></span>
            </span>
            <Badge
                variant="secondary"
                className="hidden shrink-0 sm:inline-flex"
            >
                {entry.project.key}
            </Badge>
            <span className="hidden max-w-40 truncate text-muted-foreground md:inline">
                {label}
            </span>
            <span className="font-mono text-xs tabular-nums">
                {formattedElapsed}
            </span>
            {onStop !== undefined && (
                <Button
                    variant="ghost"
                    size="icon"
                    className="size-7 shrink-0"
                    onClick={onStop}
                    disabled={isStopping}
                    aria-label="Stop timer"
                    data-testid="global-timer-stop"
                >
                    <Square className="size-3.5" />
                </Button>
            )}
        </div>
    );
}
