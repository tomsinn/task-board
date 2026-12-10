import { Play } from 'lucide-react';
import { useState } from 'react';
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
import { NONE_VALUE } from '@/lib/task-form';
import type { TimerProject, TimerStartPayload } from '@/types/time-tracking';

type Props = {
    projects: TimerProject[];
    onStart: (payload: TimerStartPayload, onStarted?: () => void) => void;
    isStarting?: boolean;
    className?: string;
};

/**
 * Inline quick-start form for the live timer: pick a project and optional
 * task, add a description, and start tracking.
 */
export function TimerStartForm({
    projects,
    onStart,
    isStarting = false,
    className,
}: Props) {
    const [projectId, setProjectId] = useState<string>(
        projects[0] !== undefined ? String(projects[0].id) : '',
    );
    const [taskId, setTaskId] = useState<string>(NONE_VALUE);
    const [description, setDescription] = useState<string>('');
    const [isBillable, setIsBillable] = useState<boolean>(true);

    const selectedProject =
        projects.find((project) => String(project.id) === projectId) ?? null;
    const tasks = selectedProject?.tasks ?? [];

    const handleSubmit = (event: React.FormEvent<HTMLFormElement>): void => {
        event.preventDefault();

        if (projectId === '' || isStarting) {
            return;
        }

        onStart(
            {
                project_id: Number(projectId),
                task_id: taskId === NONE_VALUE ? null : Number(taskId),
                description:
                    description.trim() === '' ? null : description.trim(),
                is_billable: isBillable,
            },
            () => {
                setDescription('');
                setTaskId(NONE_VALUE);
            },
        );
    };

    if (projects.length === 0) {
        return (
            <p
                className="text-sm text-muted-foreground"
                data-testid="timer-start-empty"
            >
                You need a project before you can start tracking time.
            </p>
        );
    }

    return (
        <form
            onSubmit={handleSubmit}
            className={`grid gap-3 sm:grid-cols-2 ${className ?? ''}`}
            data-testid="timer-start-form"
        >
            <div className="grid gap-1.5">
                <Label htmlFor="timer-project">Project</Label>
                <Select
                    value={projectId}
                    onValueChange={(value) => {
                        setProjectId(value);
                        setTaskId(NONE_VALUE);
                    }}
                >
                    <SelectTrigger id="timer-project">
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
            </div>

            <div className="grid gap-1.5">
                <Label htmlFor="timer-task">Task</Label>
                <Select value={taskId} onValueChange={setTaskId}>
                    <SelectTrigger id="timer-task">
                        <SelectValue placeholder="Select a task" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value={NONE_VALUE}>No task</SelectItem>
                        {tasks.map((task) => (
                            <SelectItem key={task.id} value={String(task.id)}>
                                {task.key !== null
                                    ? `${task.key} — ${task.title}`
                                    : task.title}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </div>

            <div className="grid gap-1.5 sm:col-span-2">
                <Label htmlFor="timer-description">Description</Label>
                <Input
                    id="timer-description"
                    value={description}
                    onChange={(event) => setDescription(event.target.value)}
                    placeholder="What are you working on?"
                    maxLength={255}
                />
            </div>

            <div className="flex items-center gap-2 sm:col-span-2">
                <Checkbox
                    id="timer-billable"
                    checked={isBillable}
                    onCheckedChange={(checked) =>
                        setIsBillable(checked === true)
                    }
                />
                <Label htmlFor="timer-billable" className="font-normal">
                    Billable
                </Label>
                <Button
                    type="submit"
                    size="sm"
                    className="ml-auto"
                    disabled={isStarting}
                    data-testid="timer-start-button"
                >
                    <Play className="size-4" />
                    {isStarting ? 'Starting…' : 'Start timer'}
                </Button>
            </div>
        </form>
    );
}
