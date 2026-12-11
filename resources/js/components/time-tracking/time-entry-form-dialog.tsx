import { X } from 'lucide-react';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useTimeEntryForm } from '@/hooks/use-time-entry-form';
import { NONE_VALUE } from '@/lib/task-form';
import type { TimeEntry, TimerProject } from '@/types/time-tracking';

type Props = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    projects: TimerProject[];
    entry?: TimeEntry | null;
    defaultProjectId?: number | null;
    defaultTaskId?: number | null;
};

/**
 * Dialog for logging a manual time entry or editing an existing one.
 * Duration accepts human formats like "1h 30m", "90m" or "01:30". When no
 * entry is given, defaultProjectId/defaultTaskId preselect the project
 * and task of the new entry.
 */
export function TimeEntryFormDialog({
    open,
    onOpenChange,
    projects,
    entry = null,
    defaultProjectId = null,
    defaultTaskId = null,
}: Props) {
    const { values, errors, processing, taskOptions, setValue, submit } =
        useTimeEntryForm({
            projects,
            entry,
            open,
            defaultProjectId,
            defaultTaskId,
            onSubmitted: () => onOpenChange(false),
        });

    const handleSubmit = (event: React.FormEvent<HTMLFormElement>): void => {
        event.preventDefault();
        submit();
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>
                        {entry !== null ? 'Edit time entry' : 'Log time'}
                    </DialogTitle>
                    <DialogDescription>
                        {entry !== null
                            ? 'Update the details of this time entry.'
                            : 'Manually record time you have already spent.'}
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={handleSubmit} className="grid gap-4">
                    <div className="grid gap-1.5">
                        <Label htmlFor="entry-project">Project</Label>
                        <Select
                            value={values.project_id}
                            onValueChange={(value) =>
                                setValue('project_id', value)
                            }
                        >
                            <SelectTrigger id="entry-project">
                                <SelectValue placeholder="Select a project" />
                            </SelectTrigger>
                            <SelectContent>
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
                        {errors.project_id !== undefined && (
                            <p className="text-xs text-destructive">
                                {errors.project_id}
                            </p>
                        )}
                    </div>

                    <div className="grid gap-1.5">
                        <Label htmlFor="entry-task">Task</Label>
                        <Select
                            value={values.task_id}
                            onValueChange={(value) =>
                                setValue('task_id', value)
                            }
                        >
                            <SelectTrigger id="entry-task">
                                <SelectValue placeholder="Select a task" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value={NONE_VALUE}>
                                    No task
                                </SelectItem>
                                {taskOptions.map((task) => (
                                    <SelectItem
                                        key={task.id}
                                        value={String(task.id)}
                                    >
                                        {task.key !== null
                                            ? `${task.key} — ${task.title}`
                                            : task.title}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>

                    <div className="grid gap-1.5">
                        <Label htmlFor="entry-description">Description</Label>
                        <Input
                            id="entry-description"
                            value={values.description}
                            onChange={(event) =>
                                setValue('description', event.target.value)
                            }
                            placeholder="What did you work on?"
                            maxLength={255}
                        />
                    </div>

                    <div className="grid gap-1.5 sm:grid-cols-2">
                        <div className="grid gap-1.5">
                            <Label htmlFor="entry-date">Date</Label>
                            <Input
                                id="entry-date"
                                type="date"
                                required
                                value={values.date}
                                onChange={(event) =>
                                    setValue('date', event.target.value)
                                }
                            />
                            {errors.date !== undefined && (
                                <p className="text-xs text-destructive">
                                    {errors.date}
                                </p>
                            )}
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="entry-start-time">Start time</Label>
                            <div className="flex items-center gap-1">
                                <Input
                                    id="entry-start-time"
                                    type="time"
                                    className="flex-1"
                                    value={values.start_time}
                                    onChange={(event) =>
                                        setValue(
                                            'start_time',
                                            event.target.value,
                                        )
                                    }
                                />
                                {values.start_time !== '' && (
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        className="size-8 shrink-0 text-muted-foreground hover:text-foreground"
                                        onClick={() =>
                                            setValue('start_time', '')
                                        }
                                        aria-label="Clear start time"
                                        data-testid="time-entry-clear-start-time"
                                    >
                                        <X className="size-3.5" />
                                    </Button>
                                )}
                            </div>
                            <p className="text-xs text-muted-foreground">
                                Optional — defaults to 9:00 AM.
                            </p>
                        </div>
                    </div>

                    <div className="grid gap-1.5">
                        <Label htmlFor="entry-duration">Duration</Label>
                        <Input
                            id="entry-duration"
                            value={values.duration}
                            onChange={(event) =>
                                setValue('duration', event.target.value)
                            }
                            placeholder="1h 30m"
                        />
                        {errors.duration !== undefined && (
                            <p className="text-xs text-destructive">
                                {errors.duration}
                            </p>
                        )}
                    </div>

                    <div className="flex items-center gap-2">
                        <Checkbox
                            id="entry-billable"
                            checked={values.is_billable}
                            onCheckedChange={(checked) =>
                                setValue('is_billable', checked === true)
                            }
                        />
                        <Label htmlFor="entry-billable" className="font-normal">
                            Billable
                        </Label>
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => onOpenChange(false)}
                            disabled={processing}
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            disabled={processing}
                            data-testid="time-entry-submit"
                        >
                            {processing
                                ? 'Saving…'
                                : entry !== null
                                  ? 'Save changes'
                                  : 'Log time'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
