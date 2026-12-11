import { useForm } from '@inertiajs/react';
import { useCallback, useEffect, useMemo } from 'react';
import TimeEntryController from '@/actions/App/Http/Controllers/TimeEntryController';
import { NONE_VALUE } from '@/lib/task-form';
import {
    combineDateAndOptionalTimeToIso,
    extractLocalDateAndTime,
    formatDurationHuman,
    parseDurationInput,
} from '@/lib/time-tracking';
import type {
    TimeEntry,
    TimeEntryFormValues,
    TimerProject,
    TimerTask,
} from '@/types/time-tracking';

export type UseTimeEntryFormOptions = {
    projects: TimerProject[];
    entry?: TimeEntry | null;
    open?: boolean;
    defaultProjectId?: number | null;
    defaultTaskId?: number | null;
    onSubmitted?: () => void;
};

export type UseTimeEntryFormReturn = {
    values: TimeEntryFormValues;
    errors: Partial<Record<keyof TimeEntryFormValues, string>>;
    processing: boolean;
    taskOptions: TimerTask[];
    setValue: <K extends keyof TimeEntryFormValues>(
        key: K,
        value: TimeEntryFormValues[K],
    ) => void;
    submit: (onSubmitted?: () => void) => void;
};

/**
 * Build the initial form values for the log/edit time entry dialog. When
 * creating a new entry, the given defaults preselect its project and task.
 */
function buildTimeEntryFormValues(
    entry: TimeEntry | null,
    projects: TimerProject[],
    defaults: {
        project_id?: number | null;
        task_id?: number | null;
    } = {},
): TimeEntryFormValues {
    const { date, time } = extractLocalDateAndTime(entry?.started_at);

    if (entry !== null) {
        return {
            project_id: String(entry.project.id),
            task_id: entry.task !== null ? String(entry.task.id) : NONE_VALUE,
            description: entry.description ?? '',
            date,
            start_time: time,
            duration:
                entry.duration_seconds > 0
                    ? formatDurationHuman(entry.duration_seconds)
                    : '',
            is_billable: entry.is_billable,
        };
    }

    const firstProject = projects[0] ?? null;
    const defaultProjectId = defaults.project_id ?? null;
    const defaultTaskId = defaults.task_id ?? null;

    return {
        project_id:
            defaultProjectId !== null
                ? String(defaultProjectId)
                : firstProject !== null
                  ? String(firstProject.id)
                  : '',
        task_id: defaultTaskId !== null ? String(defaultTaskId) : NONE_VALUE,
        description: '',
        date,
        start_time: time,
        duration: '',
        is_billable: true,
    };
}

/**
 * Owns the Inertia form state behind the time entry dialog: field values,
 * client-side duration parsing, and the store/update mutation dispatch.
 */
export function useTimeEntryForm({
    projects,
    entry = null,
    open = true,
    defaultProjectId = null,
    defaultTaskId = null,
    onSubmitted,
}: UseTimeEntryFormOptions): UseTimeEntryFormReturn {
    const initialValues = useMemo(
        () =>
            buildTimeEntryFormValues(entry, projects, {
                project_id: defaultProjectId,
                task_id: defaultTaskId,
            }),
        [entry, projects, defaultProjectId, defaultTaskId],
    );
    const form = useForm<TimeEntryFormValues>(initialValues);

    // Reset whenever the dialog (re)opens or targets another entry.
    useEffect(() => {
        if (!open) {
            return;
        }

        form.resetAndClearErrors();
        form.setData(initialValues);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, entry]);

    const taskOptions = useMemo<TimerTask[]>(() => {
        const project = projects.find(
            (candidate) => String(candidate.id) === form.data.project_id,
        );

        return project?.tasks ?? [];
    }, [projects, form.data.project_id]);

    const setValue = useCallback(
        <K extends keyof TimeEntryFormValues>(
            key: K,
            value: TimeEntryFormValues[K],
        ): void => {
            form.setData((current) => {
                const next = { ...current, [key]: value };

                if (key === 'project_id') {
                    next.task_id = NONE_VALUE;
                }

                return next;
            });
            form.clearErrors(key);
        },
        // eslint-disable-next-line react-hooks/exhaustive-deps
        [],
    );

    const submit = useCallback(
        (onSuccess?: () => void): void => {
            if (form.data.project_id === '') {
                form.setError('project_id', 'Choose a project.');

                return;
            }

            const durationSeconds = parseDurationInput(form.data.duration);

            if (durationSeconds === null) {
                form.setError(
                    'duration',
                    'Enter a duration like "1h 30m", "90m" or "01:30".',
                );

                return;
            }

            if (form.data.date === '') {
                form.setError('date', 'Choose a date.');

                return;
            }

            form.transform(() => ({
                project_id: Number(form.data.project_id),
                task_id:
                    form.data.task_id === NONE_VALUE || form.data.task_id === ''
                        ? null
                        : Number(form.data.task_id),
                description:
                    form.data.description.trim() === ''
                        ? null
                        : form.data.description.trim(),
                started_at: combineDateAndOptionalTimeToIso(
                    form.data.date,
                    form.data.start_time,
                ),
                duration_seconds: durationSeconds,
                is_billable: form.data.is_billable,
            }));

            const options = {
                preserveScroll: true,
                onSuccess: () => {
                    onSubmitted?.();
                    onSuccess?.();
                },
            };

            if (entry !== null) {
                form.patch(
                    TimeEntryController.update.url({ timeEntry: entry.id }),
                    options,
                );
            } else {
                form.post(TimeEntryController.store.url(), options);
            }
        },
        // eslint-disable-next-line react-hooks/exhaustive-deps
        [form.data, entry],
    );

    return {
        values: form.data,
        errors: form.errors as Partial<
            Record<keyof TimeEntryFormValues, string>
        >,
        processing: form.processing,
        taskOptions,
        setValue,
        submit,
    };
}
