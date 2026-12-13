import type { PageProps } from '@/types';

/**
 * A task that can be targeted by the live timer or a logged time entry.
 */
export type TimerTask = {
    id: number;
    key: string | null;
    title: string;
};

/**
 * A task from the time tracking page props, carrying its owning project.
 */
export type TimeTrackingTask = TimerTask & {
    project_id: number;
};

/**
 * A project with its open tasks, used for the quick-start timer form.
 * Mirrors the `timerProjects` shared prop.
 */
export type TimerProject = {
    id: number;
    name: string;
    key: string;
    tasks: TimerTask[];
};

/**
 * A project summary used in filter dropdowns and timer labels.
 */
export type TimerProjectSummary = {
    id: number;
    name: string;
    key: string;
};

/**
 * Payload accepted by `POST /time-entries/start`.
 */
export type TimerStartPayload = {
    project_id: number;
    task_id: number | null;
    description: string | null;
    is_billable: boolean;
};

/**
 * Shared props (HandleInertiaRequests) that expose the live timer state
 * to every authenticated page.
 */
export type TimerSharedProps = {
    activeTimer: TimeEntry | null;
    activeTimerElapsedSeconds: number | null;
    timerProjects: TimerProject[];
};

/**
 * The project a time entry is tracked against.
 */
export type TimeEntryProject = TimerProjectSummary;

/**
 * The task a time entry is tracked against, if any.
 */
export type TimeEntryTask = {
    id: number;
    title: string;
};

/**
 * The user who tracked the time entry.
 */
export type TimeEntryUser = {
    id: number;
    name: string;
};

/**
 * A single time entry, serialized by TimeEntryResource.
 */
export type TimeEntry = {
    id: number;
    description: string | null;
    started_at: string;
    ended_at: string | null;
    duration_seconds: number;
    is_billable: boolean;
    is_running: boolean;
    project: TimeEntryProject;
    task: TimeEntryTask | null;
    user: TimeEntryUser;
};

/**
 * One day of the weekly summary breakdown.
 */
export type TimeTrackingSummaryDay = {
    date: string;
    total_seconds: number;
    billable_seconds: number;
};

/**
 * The tracked-time summary for the requested week.
 */
export type TimeTrackingSummary = {
    total_seconds: number;
    billable_seconds: number;
    daily_breakdown: TimeTrackingSummaryDay[];
};

/**
 * Entries grouped per calendar day for the timeline view.
 */
export type TimeEntryDayGroup = {
    date: string;
    entries: TimeEntry[];
    total_seconds: number;
};

/**
 * Active list filters for the time tracking overview.
 */
export type TimeTrackingFilters = {
    project_id: number | null;
    billable: boolean | null;
};

/**
 * Page props for the time tracking overview.
 */
export type TimeTrackingPageProps = PageProps & {
    entries: TimeEntry[];
    week_start: string;
    week_end: string;
    summary: TimeTrackingSummary;
    projects: TimerProjectSummary[];
    tasks: TimeTrackingTask[];
    filters: TimeTrackingFilters;
};

/**
 * Form values for the log/edit time entry dialog. Select fields are kept
 * as strings for Radix Select compatibility. `date` is a YYYY-MM-DD key and
 * `start_time` an optional HH:mm value; both are combined into an ISO
 * `started_at` on submit.
 */
export type TimeEntryFormValues = {
    project_id: string;
    task_id: string;
    description: string;
    date: string;
    start_time: string;
    duration: string;
    is_billable: boolean;
};
