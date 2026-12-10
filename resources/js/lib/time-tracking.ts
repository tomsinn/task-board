import type {
    TimeEntry,
    TimeEntryDayGroup,
    TimeTrackingTask,
    TimerProject,
    TimerProjectSummary,
} from '@/types/time-tracking';

const pad = (value: number): string => String(value).padStart(2, '0');

const toLocalDateKey = (date: Date): string =>
    `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;

/**
 * Format a duration in seconds as an HH:MM:SS clock string, used by the
 * live timer display.
 */
export function formatDurationClock(totalSeconds: number): string {
    const seconds = Math.max(0, Math.floor(totalSeconds));
    const hours = Math.floor(seconds / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);

    return `${pad(hours)}:${pad(minutes)}:${pad(seconds % 60)}`;
}

/**
 * Format a duration in seconds as a compact human label, e.g. "1h 30m",
 * "45m" or "30s".
 */
export function formatDurationHuman(totalSeconds: number): string {
    const seconds = Math.max(0, Math.round(totalSeconds));
    const hours = Math.floor(seconds / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);

    if (hours === 0) {
        return minutes > 0 ? `${minutes}m` : seconds > 0 ? `${seconds}s` : '0m';
    }

    return minutes > 0 ? `${hours}h ${minutes}m` : `${hours}h`;
}

/**
 * Compute the elapsed whole seconds between an ISO start timestamp and the
 * given epoch milliseconds (defaults to now).
 */
export function computeElapsedSeconds(
    startedAtIso: string,
    nowMs: number = Date.now(),
): number {
    const startedAtMs = new Date(startedAtIso).getTime();

    if (Number.isNaN(startedAtMs)) {
        return 0;
    }

    return Math.max(0, Math.floor((nowMs - startedAtMs) / 1000));
}

/**
 * Parse a human duration into whole seconds. Supported formats:
 * - clock notation: "1:30", "01:30:45"
 * - decimal hours: "1.5"
 * - unit tokens: "1h 30m", "1h30m", "90m", "45s"
 *
 * Returns null when the input cannot be interpreted.
 */
export function parseDurationInput(input: string): number | null {
    const value = input.trim().toLowerCase();

    if (value === '') {
        return null;
    }

    const clock = value.match(/^(\d+):(\d{1,2})(?::(\d{1,2}))?$/);

    if (clock !== null) {
        const minutes = Number(clock[2]);
        const seconds = clock[3] !== undefined ? Number(clock[3]) : 0;

        if (minutes >= 60 || seconds >= 60) {
            return null;
        }

        return Number(clock[1]) * 3600 + minutes * 60 + seconds;
    }

    if (/^\d+(\.\d+)?$/.test(value)) {
        return Math.round(Number(value) * 3600);
    }

    const compound = value.match(
        /^(?:(\d+(?:\.\d+)?)\s*h)?\s*(?:(\d+(?:\.\d+)?)\s*m)?\s*(?:(\d+(?:\.\d+)?)\s*s)?$/,
    );

    if (
        compound !== null &&
        compound.slice(1).some((part) => part !== undefined)
    ) {
        const hours = compound[1] !== undefined ? Number(compound[1]) : 0;
        const minutes = compound[2] !== undefined ? Number(compound[2]) : 0;
        const seconds = compound[3] !== undefined ? Number(compound[3]) : 0;

        return Math.round(hours * 3600 + minutes * 60 + seconds);
    }

    return null;
}

/**
 * Group time entries per calendar day (based on the started_at date),
 * preserving the given order within each day.
 */
export function groupEntriesByDate(entries: TimeEntry[]): TimeEntryDayGroup[] {
    const groups = new Map<string, TimeEntry[]>();

    for (const entry of entries) {
        const date = entry.started_at.slice(0, 10);
        const group = groups.get(date);

        if (group !== undefined) {
            group.push(entry);
        } else {
            groups.set(date, [entry]);
        }
    }

    return [...groups.entries()].map(([date, dayEntries]) => ({
        date,
        entries: dayEntries,
        total_seconds: dayEntries.reduce(
            (sum, entry) => sum + entry.duration_seconds,
            0,
        ),
    }));
}

/**
 * Shift a YYYY-MM-DD week start date by the given number of days and
 * return the resulting date key.
 */
export function shiftWeekStart(weekStartIso: string, days: number): string {
    const date = new Date(`${weekStartIso}T00:00:00`);
    date.setDate(date.getDate() + days);

    return toLocalDateKey(date);
}

/**
 * Format a week range for the page header, e.g. "Dec 8 – Dec 14, 2026".
 */
export function formatWeekRange(
    weekStartIso: string,
    weekEndIso: string,
): string {
    const start = new Date(`${weekStartIso}T00:00:00`);
    const end = new Date(`${weekEndIso}T00:00:00`);
    const startLabel = start.toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
    });
    const endLabel = end.toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
    });

    return `${startLabel} \u2013 ${endLabel}, ${end.getFullYear()}`;
}

/**
 * Format a YYYY-MM-DD date key as a readable day label, e.g.
 * "Mon, Dec 8".
 */
export function formatDayLabel(dateIso: string): string {
    return new Date(`${dateIso}T00:00:00`).toLocaleDateString('en-US', {
        weekday: 'short',
        month: 'short',
        day: 'numeric',
    });
}

/**
 * Format a YYYY-MM-DD date key as a short weekday label, e.g. "Mon".
 */
export function formatWeekdayLabel(dateIso: string): string {
    return new Date(`${dateIso}T00:00:00`).toLocaleDateString('en-US', {
        weekday: 'short',
    });
}

/**
 * Format an ISO timestamp as a local clock time, e.g. "2:30 PM".
 */
export function formatTimeOfDay(iso: string): string {
    const date = new Date(iso);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    return date.toLocaleTimeString('en-US', {
        hour: 'numeric',
        minute: '2-digit',
    });
}

/**
 * Convert an ISO timestamp to the value accepted by an input of type
 * "datetime-local", e.g. "2026-12-10T14:30".
 */
export function toDatetimeLocalValue(iso: string): string {
    const date = new Date(iso);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    return `${toLocalDateKey(date)}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

/**
 * The current local time formatted for an input of type "datetime-local".
 */
export function currentDatetimeLocalValue(): string {
    return toDatetimeLocalValue(new Date().toISOString());
}

/**
 * Group the flat task list from the time tracking page props by project,
 * producing the nested shape used by the timer start form.
 */
export function groupTasksByProject(
    projects: TimerProjectSummary[],
    tasks: TimeTrackingTask[],
): TimerProject[] {
    return projects.map((project) => ({
        id: project.id,
        name: project.name,
        key: project.key,
        tasks: tasks
            .filter((task) => task.project_id === project.id)
            .map(({ id, key, title }) => ({ id, key, title })),
    }));
}
