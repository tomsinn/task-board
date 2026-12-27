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
 * Compute the Monday of the current week as a YYYY-MM-DD date key,
 * mirroring the server-side start-of-week convention.
 */
export function currentWeekStart(): string {
    const today = new Date();
    const daysFromMonday = (today.getDay() + 6) % 7;
    today.setDate(today.getDate() - daysFromMonday);

    return toLocalDateKey(today);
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
 * Extract the local calendar date (YYYY-MM-DD) and clock time (HH:mm,
 * 24-hour) from an ISO timestamp. When no timestamp is given (new manual
 * entry), defaults to today's local date and an empty, optional time.
 */
export function extractLocalDateAndTime(isoString?: string | null): {
    date: string;
    time: string;
} {
    const date =
        isoString !== undefined && isoString !== null
            ? new Date(isoString)
            : new Date();

    if (Number.isNaN(date.getTime())) {
        return { date: toLocalDateKey(new Date()), time: '' };
    }

    return {
        date: toLocalDateKey(date),
        time: `${pad(date.getHours())}:${pad(date.getMinutes())}`,
    };
}

/**
 * Combine a YYYY-MM-DD date with an optional HH:mm time into an ISO
 * timestamp. A blank time defaults to 09:00 local. Date-time strings
 * without an offset are interpreted as local time, so the returned ISO
 * string is the exact UTC instant of the local selection.
 */
export function combineDateAndOptionalTimeToIso(
    date: string,
    time?: string,
): string {
    const parsedTime = (time ?? '').trim().match(/^(\d{1,2}):(\d{2})$/);
    const hours = parsedTime !== null ? Number(parsedTime[1]) : 9;
    const minutes = parsedTime !== null ? Number(parsedTime[2]) : 0;

    return new Date(`${date}T${pad(hours)}:${pad(minutes)}:00`).toISOString();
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
