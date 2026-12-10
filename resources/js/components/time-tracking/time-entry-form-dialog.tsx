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
};

/**
 * Dialog for logging a manual time entry or editing an existing one.
 * Duration accepts human formats like "1h 30m", "90m" or "01:30".
 */
export function TimeEntryFormDialog({
    open,
    onOpenChange,
    projects,
    entry = null,
}: Props) {
    const { values, errors, processing, taskOptions, setValue, submit } =
        useTimeEntryForm({
            projects,
            entry,
            open,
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
                            <Label htmlFor="entry-started-at">Started at</Label>
                            <Input
                                id="entry-started-at"
                                type="datetime-local"
                                value={values.started_at}
                                onChange={(event) =>
                                    setValue('started_at', event.target.value)
                                }
                            />
                            {errors.started_at !== undefined && (
                                <p className="text-xs text-destructive">
                                    {errors.started_at}
                                </p>
                            )}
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
