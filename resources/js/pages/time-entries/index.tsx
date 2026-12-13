import { Head, usePage } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, Plus } from 'lucide-react';
import { useMemo, useState } from 'react';
import { GlobalTimerRunning } from '@/components/time-tracking/global-timer-running';
import { TimeEntryDayGroupCard } from '@/components/time-tracking/time-entry-day-group-card';
import { TimeEntryFormDialog } from '@/components/time-tracking/time-entry-form-dialog';
import { TimeEntriesSummaryBar } from '@/components/time-tracking/time-entries-summary-bar';
import { TimerStartForm } from '@/components/time-tracking/timer-start-form';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useLiveTimer } from '@/hooks/use-live-timer';
import { usePermission } from '@/hooks/use-permission';
import { useTimeEntriesFilter } from '@/hooks/use-time-entries-filter';
import { formatWeekRange, groupEntriesByDate } from '@/lib/time-tracking';
import timeEntriesRoutes from '@/routes/time-entries';
import type { TimeEntry, TimeTrackingPageProps } from '@/types/time-tracking';

const BILLABLE_ALL = 'all';
const BILLABLE_YES = 'yes';
const BILLABLE_NO = 'no';

export default function TimeEntries() {
    const { entries, week_start, week_end, summary, projects } =
        usePage<TimeTrackingPageProps>().props;
    const {
        activeTimer,
        timerProjects,
        formattedElapsed,
        isStarting,
        startTimer,
        stopTimer,
    } = useLiveTimer();
    const {
        projectId,
        billable,
        shiftWeek,
        setProjectId,
        setBillable,
        deleteEntry,
    } = useTimeEntriesFilter();
    const { can } = usePermission();
    const canCreateTimeEntry = can('time-entries.create');

    const [logDialogOpen, setLogDialogOpen] = useState(false);
    const [editingEntry, setEditingEntry] = useState<TimeEntry | null>(null);

    const dayGroups = useMemo(() => groupEntriesByDate(entries), [entries]);

    const openEditDialog = (entry: TimeEntry): void => {
        setEditingEntry(entry);
        setLogDialogOpen(true);
    };

    const openLogDialog = (): void => {
        setEditingEntry(null);
        setLogDialogOpen(true);
    };

    const closeDialog = (open: boolean): void => {
        setLogDialogOpen(open);

        if (!open) {
            setEditingEntry(null);
        }
    };

    return (
        <>
            <Head title="Time Tracking" />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-semibold">Time Tracking</h1>
                        <p className="text-sm text-muted-foreground">
                            {formatWeekRange(week_start, week_end)}
                        </p>
                    </div>
                    <div className="flex items-center gap-2">
                        <Button
                            variant="outline"
                            size="icon"
                            onClick={() => shiftWeek(-7)}
                            aria-label="Previous week"
                        >
                            <ChevronLeft className="size-4" />
                        </Button>
                        <Button
                            variant="outline"
                            size="icon"
                            onClick={() => shiftWeek(7)}
                            aria-label="Next week"
                        >
                            <ChevronRight className="size-4" />
                        </Button>
                        {canCreateTimeEntry && (
                            <Button
                                onClick={openLogDialog}
                                data-testid="log-time-button"
                            >
                                <Plus className="size-4" />
                                Log time
                            </Button>
                        )}
                    </div>
                </div>

                <TimeEntriesSummaryBar summary={summary} />

                {(activeTimer !== null || canCreateTimeEntry) && (
                    <Card className="gap-4 py-4" data-testid="timer-card">
                        <CardContent className="px-5">
                            {activeTimer !== null ? (
                                <GlobalTimerRunning
                                    entry={activeTimer}
                                    formattedElapsed={formattedElapsed}
                                    onStop={stopTimer}
                                />
                            ) : (
                                <TimerStartForm
                                    projects={timerProjects}
                                    isStarting={isStarting}
                                    onStart={startTimer}
                                />
                            )}
                        </CardContent>
                    </Card>
                )}

                <div className="flex flex-wrap items-end gap-4">
                    <div className="grid w-56 gap-1.5">
                        <Label htmlFor="filter-project">Project</Label>
                        <Select
                            value={
                                projectId !== null ? String(projectId) : 'all'
                            }
                            onValueChange={(value) =>
                                setProjectId(
                                    value === 'all' ? null : Number(value),
                                )
                            }
                        >
                            <SelectTrigger id="filter-project">
                                <SelectValue placeholder="All projects" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">
                                    All projects
                                </SelectItem>
                                {projects.map((project) => (
                                    <SelectItem
                                        key={project.id}
                                        value={String(project.id)}
                                    >
                                        {project.name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>
                    <div className="grid w-40 gap-1.5">
                        <Label htmlFor="filter-billable">Billable</Label>
                        <Select
                            value={
                                billable === null
                                    ? BILLABLE_ALL
                                    : billable
                                      ? BILLABLE_YES
                                      : BILLABLE_NO
                            }
                            onValueChange={(value) =>
                                setBillable(
                                    value === BILLABLE_ALL
                                        ? null
                                        : value === BILLABLE_YES,
                                )
                            }
                        >
                            <SelectTrigger id="filter-billable">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value={BILLABLE_ALL}>
                                    All entries
                                </SelectItem>
                                <SelectItem value={BILLABLE_YES}>
                                    Billable only
                                </SelectItem>
                                <SelectItem value={BILLABLE_NO}>
                                    Non-billable only
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </div>

                {dayGroups.length === 0 ? (
                    <Card className="py-10" data-testid="time-entries-empty">
                        <CardContent className="text-center text-sm text-muted-foreground">
                            No time tracked for this week yet. Start the timer
                            or log time manually.
                        </CardContent>
                    </Card>
                ) : (
                    dayGroups.map((group) => (
                        <TimeEntryDayGroupCard
                            key={group.date}
                            group={group}
                            onEdit={openEditDialog}
                            onDelete={deleteEntry}
                        />
                    ))
                )}

                <TimeEntryFormDialog
                    open={logDialogOpen}
                    onOpenChange={closeDialog}
                    projects={timerProjects}
                    entry={editingEntry}
                />
            </div>
        </>
    );
}

TimeEntries.layout = {
    breadcrumbs: [
        {
            title: 'Time Tracking',
            href: timeEntriesRoutes.index(),
        },
    ],
};
