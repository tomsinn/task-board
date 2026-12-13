import { useMemo, useState } from 'react';
import { router, usePage } from '@inertiajs/react';
import { Pencil, Play, Plus, Square, Trash2 } from 'lucide-react';
import TimeEntryController from '@/actions/App/Http/Controllers/TimeEntryController';
import { TimeEntryFormDialog } from '@/components/time-tracking/time-entry-form-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    extractLocalDateAndTime,
    formatDayLabel,
    formatDurationHuman,
    formatTimeOfDay,
} from '@/lib/time-tracking';
import { useLiveTimer } from '@/hooks/use-live-timer';
import { usePermission } from '@/hooks/use-permission';
import type { PageProps } from '@/types';
import type { BoardTask } from '@/types/board';
import type { TimeEntry, TimerProject } from '@/types/time-tracking';

const RECENT_ENTRIES_LIMIT = 5;

type Props = {
    task: BoardTask;
};

/**
 * Time tracking block for a board task: a live timer start/stop control,
 * a manual log-time dialog preselected to the task, the total logged
 * duration (stored entries plus the live timer), and a compact list of
 * recent entries. Edit/delete are limited to the entry owner and
 * administrators, mirroring TimeEntryPolicy.
 */
export function TaskTimeTrackingSection({ task }: Props) {
    const {
        activeTimer,
        timerProjects,
        elapsedSeconds,
        formattedElapsed,
        isStarting,
        isStopping,
        startTimer,
        stopTimer,
    } = useLiveTimer();
    const { can, hasAnyRole } = usePermission();
    const currentUserId = usePage<PageProps>().props.auth?.user?.id ?? null;
    const isAdmin = hasAnyRole(['admin', 'super-admin']);
    const canCreateTimeEntry = can('time-entries.create');
    const canUpdateTimer = can('time-entries.update');

    const [dialogOpen, setDialogOpen] = useState(false);
    const [editingEntry, setEditingEntry] = useState<TimeEntry | null>(null);
    const [deletingId, setDeletingId] = useState<number | null>(null);

    const isTimerRunningForTask =
        activeTimer !== null && activeTimer.task?.id === task.id;

    // The shared timer payload only carries open tasks, so make sure this
    // task (possibly sitting in a completed column) is selectable in the
    // dialog.
    const dialogProjects = useMemo<TimerProject[]>(
        () =>
            timerProjects.map((project) => {
                if (
                    project.id !== task.project_id ||
                    project.tasks.some((candidate) => candidate.id === task.id)
                ) {
                    return project;
                }

                return {
                    ...project,
                    tasks: [
                        ...project.tasks,
                        { id: task.id, key: task.key, title: task.title },
                    ],
                };
            }),
        [timerProjects, task],
    );

    const entries = task.time_entries ?? [];
    const recentEntries = entries.slice(0, RECENT_ENTRIES_LIMIT);
    const loggedSeconds =
        (task.logged_seconds ?? 0) +
        (isTimerRunningForTask ? elapsedSeconds : 0);

    const handleStartTimer = (): void => {
        startTimer({
            project_id: task.project_id,
            task_id: task.id,
            description: task.title,
            is_billable: true,
        });
    };

    const handleDeleteEntry = (entry: TimeEntry): void => {
        setDeletingId(entry.id);
        router.delete(
            TimeEntryController.destroy.url({ timeEntry: entry.id }),
            {
                preserveScroll: true,
                preserveState: true,
                onFinish: () => setDeletingId(null),
            },
        );
    };

    const canEditEntry = (entry: TimeEntry): boolean =>
        (isAdmin || entry.user.id === currentUserId) &&
        can('time-entries.update');

    const canDeleteEntry = (entry: TimeEntry): boolean =>
        (isAdmin || entry.user.id === currentUserId) &&
        can('time-entries.delete');

    return (
        <section
            className="flex flex-col gap-3 border-t p-4"
            data-testid="task-time-tracking-section"
        >
            <div className="flex items-center justify-between gap-2">
                <h3 className="text-sm font-medium">Time tracking</h3>
                <span
                    className="text-xs text-muted-foreground"
                    data-testid="task-time-total"
                >
                    {formatDurationHuman(loggedSeconds)} logged
                </span>
            </div>

            <div className="flex flex-wrap items-center gap-2">
                {isTimerRunningForTask ? (
                    <>
                        <span
                            className="flex items-center gap-1.5 rounded-md border border-emerald-500/40 bg-emerald-500/5 px-2 py-1 font-mono text-sm text-emerald-600 tabular-nums dark:text-emerald-400"
                            data-testid="task-time-elapsed"
                        >
                            <span className="relative flex size-2">
                                <span className="absolute inline-flex size-full animate-ping rounded-full bg-emerald-400 opacity-75" />
                                <span className="relative inline-flex size-2 rounded-full bg-emerald-500" />
                            </span>
                            {formattedElapsed}
                        </span>
                        {canUpdateTimer && (
                            <Button
                                variant="outline"
                                size="sm"
                                disabled={isStopping}
                                data-testid="task-time-stop"
                                onClick={stopTimer}
                            >
                                <Square className="size-3.5" />
                                {isStopping ? 'Stopping…' : 'Stop timer'}
                            </Button>
                        )}
                    </>
                ) : (
                    canCreateTimeEntry && (
                        <Button
                            variant="outline"
                            size="sm"
                            disabled={isStarting}
                            data-testid="task-time-start"
                            onClick={handleStartTimer}
                        >
                            <Play className="size-3.5" />
                            {isStarting ? 'Starting…' : 'Start timer'}
                        </Button>
                    )
                )}

                {canCreateTimeEntry && (
                    <Button
                        variant="outline"
                        size="sm"
                        data-testid="task-time-log"
                        onClick={() => {
                            setEditingEntry(null);
                            setDialogOpen(true);
                        }}
                    >
                        <Plus className="size-3.5" />
                        Log time
                    </Button>
                )}
            </div>

            {recentEntries.length > 0 && (
                <ul className="flex flex-col" data-testid="task-time-entries">
                    {recentEntries.map((entry) => (
                        <li
                            key={entry.id}
                            className="flex items-center gap-2 border-b py-1.5 last:border-b-0"
                            data-testid={`task-time-entry-${entry.id}`}
                        >
                            <div className="min-w-0 flex-1">
                                <p className="truncate text-sm">
                                    {entry.description ?? 'Time entry'}
                                </p>
                                <p className="truncate text-xs text-muted-foreground">
                                    {entry.user.name} ·{' '}
                                    {formatDayLabel(
                                        extractLocalDateAndTime(
                                            entry.started_at,
                                        ).date,
                                    )}{' '}
                                    · {formatTimeOfDay(entry.started_at)}
                                </p>
                            </div>
                            {entry.is_billable && (
                                <Badge
                                    variant="secondary"
                                    className="shrink-0 text-[10px]"
                                >
                                    Billable
                                </Badge>
                            )}
                            <span className="shrink-0 font-mono text-xs text-muted-foreground tabular-nums">
                                {entry.is_running
                                    ? formattedElapsed
                                    : formatDurationHuman(
                                          entry.duration_seconds,
                                      )}
                            </span>
                            {(canEditEntry(entry) || canDeleteEntry(entry)) && (
                                <div className="flex shrink-0 items-center">
                                    {canEditEntry(entry) && (
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            className="size-7 shrink-0"
                                            aria-label="Edit time entry"
                                            data-testid={`task-time-entry-edit-${entry.id}`}
                                            onClick={() => {
                                                setEditingEntry(entry);
                                                setDialogOpen(true);
                                            }}
                                        >
                                            <Pencil className="size-3.5" />
                                        </Button>
                                    )}
                                    {canDeleteEntry(entry) && (
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            className="size-7 shrink-0"
                                            aria-label="Delete time entry"
                                            disabled={deletingId === entry.id}
                                            data-testid={`task-time-entry-delete-${entry.id}`}
                                            onClick={() =>
                                                handleDeleteEntry(entry)
                                            }
                                        >
                                            <Trash2 className="size-3.5 text-destructive" />
                                        </Button>
                                    )}
                                </div>
                            )}
                        </li>
                    ))}
                </ul>
            )}

            <TimeEntryFormDialog
                open={dialogOpen}
                onOpenChange={setDialogOpen}
                projects={dialogProjects}
                entry={editingEntry}
                defaultProjectId={task.project_id}
                defaultTaskId={task.id}
            />
        </section>
    );
}
