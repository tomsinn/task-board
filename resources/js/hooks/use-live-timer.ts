import { router, usePage } from '@inertiajs/react';
import { useCallback, useEffect, useState } from 'react';
import TimeEntryController from '@/actions/App/Http/Controllers/TimeEntryController';
import {
    computeElapsedSeconds,
    formatDurationClock,
} from '@/lib/time-tracking';
import type { PageProps } from '@/types';
import type {
    TimeEntry,
    TimerProject,
    TimerSharedProps,
    TimerStartPayload,
} from '@/types/time-tracking';

export type UseLiveTimerReturn = {
    activeTimer: TimeEntry | null;
    timerProjects: TimerProject[];
    elapsedSeconds: number;
    formattedElapsed: string;
    isStarting: boolean;
    isStopping: boolean;
    startTimer: (payload: TimerStartPayload, onStarted?: () => void) => void;
    stopTimer: () => void;
};

/**
 * Owns the live timer state: reads the shared `activeTimer` payload from
 * the Inertia page props, ticks a one-second clock while a timer is
 * running, and dispatches the start/stop mutations.
 */
export function useLiveTimer(): UseLiveTimerReturn {
    const { activeTimer, activeTimerElapsedSeconds, timerProjects } = usePage<
        PageProps & TimerSharedProps
    >().props;
    const [nowMs, setNowMs] = useState<number | null>(null);
    const [isStarting, setIsStarting] = useState(false);
    const [isStopping, setIsStopping] = useState(false);

    const activeTimerId = activeTimer?.id ?? null;

    // Keep the displayed clock in sync while a timer is running.
    useEffect(() => {
        if (activeTimerId === null) {
            return;
        }

        setNowMs(Date.now());
        const interval = setInterval(() => setNowMs(Date.now()), 1000);

        return () => clearInterval(interval);
    }, [activeTimerId]);

    // Render the server-computed elapsed seconds until the client clock
    // takes over after mount, so SSR markup and hydration always match.
    const elapsedSeconds =
        activeTimer === null
            ? 0
            : nowMs !== null
              ? computeElapsedSeconds(activeTimer.started_at, nowMs)
              : (activeTimerElapsedSeconds ?? 0);

    const startTimer = useCallback(
        (payload: TimerStartPayload, onStarted?: () => void): void => {
            router.post(TimeEntryController.start.url(), payload, {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setIsStarting(true),
                onFinish: () => setIsStarting(false),
                onSuccess: () => onStarted?.(),
            });
        },
        [],
    );

    const stopTimer = useCallback((): void => {
        if (activeTimerId === null) {
            return;
        }

        router.post(
            TimeEntryController.stop.url({ timeEntry: activeTimerId }),
            {},
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setIsStopping(true),
                onFinish: () => setIsStopping(false),
            },
        );
    }, [activeTimerId]);

    return {
        activeTimer,
        timerProjects,
        elapsedSeconds,
        formattedElapsed: formatDurationClock(elapsedSeconds),
        isStarting,
        isStopping,
        startTimer,
        stopTimer,
    };
}
