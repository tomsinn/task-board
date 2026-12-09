import { formatActivityDescription } from '@/lib/task-activity';
import { useInitials } from '@/hooks/use-initials';
import type { BoardTaskActivity } from '@/types/board';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';

type TaskActivityTimelineProps = {
    activities: BoardTaskActivity[];
};

/**
 * Format an ISO-8601 timestamp for a compact activity feed, e.g. "Dec 8, 2:14 PM".
 */
function formatActivityTimestamp(timestamp: string | null): string {
    if (timestamp === null) {
        return '';
    }

    const date = new Date(timestamp);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    return date.toLocaleString(undefined, {
        month: 'short',
        day: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    });
}

export function TaskActivityTimeline({
    activities,
}: TaskActivityTimelineProps) {
    const getInitials = useInitials();

    // Activity entries arrive newest-first from the API.
    const ordered = [...activities].reverse();

    return (
        <div className="space-y-4">
            <h2 className="text-sm font-semibold">Activity</h2>

            {ordered.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    No activity yet.
                </p>
            ) : (
                <ol className="space-y-3">
                    {ordered.map((activity) => {
                        const actorName = activity.actor?.name ?? 'System';
                        const initials =
                            activity.actor !== null
                                ? getInitials(activity.actor.name)
                                : '—';

                        return (
                            <li key={activity.id} className="flex gap-3">
                                <Avatar className="h-6 w-6">
                                    <AvatarFallback className="text-[10px]">
                                        {initials}
                                    </AvatarFallback>
                                </Avatar>

                                <div className="min-w-0 flex-1">
                                    <p className="text-sm">
                                        <span className="font-medium">
                                            {actorName}
                                        </span>{' '}
                                        {formatActivityDescription(activity)}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        {formatActivityTimestamp(
                                            activity.created_at,
                                        )}
                                    </p>
                                </div>
                            </li>
                        );
                    })}
                </ol>
            )}
        </div>
    );
}
