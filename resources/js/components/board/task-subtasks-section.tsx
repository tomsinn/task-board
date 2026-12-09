import { Plus, Trash2 } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTaskSubtasks } from '@/hooks/use-task-subtasks';
import { cn } from '@/lib/utils';
import type { BoardTask } from '@/types/board';

type Props = {
    task: BoardTask;
    projectId: number;
    canEdit: boolean;
};

/**
 * Checklist section for a board task: subtask rows with completion toggles
 * and delete actions, a mini progress bar, and a quick-add input for board
 * editors.
 */
export function TaskSubtasksSection({ task, projectId, canEdit }: Props) {
    const subtasks = useTaskSubtasks(task, projectId);
    const total = task.subtasks.length;
    const completed = task.subtasks.filter((s) => s.is_completed).length;
    const progress = total > 0 ? Math.round((completed / total) * 100) : 0;

    return (
        <section
            className="flex flex-col gap-3 border-t p-4"
            data-testid="task-subtasks-section"
        >
            <div className="flex items-center justify-between gap-2">
                <h3 className="text-sm font-medium">
                    Subtasks ({completed}/{total})
                </h3>
                {total > 0 && (
                    <span className="text-xs text-muted-foreground">
                        {progress}%
                    </span>
                )}
            </div>

            {total > 0 && (
                <div
                    className="h-1.5 w-full overflow-hidden rounded-full bg-muted"
                    role="progressbar"
                    aria-valuemin={0}
                    aria-valuemax={100}
                    aria-valuenow={progress}
                    data-testid="task-subtasks-progress"
                >
                    <div
                        className="h-full rounded-full bg-emerald-500 transition-all"
                        style={{ width: `${progress}%` }}
                    />
                </div>
            )}

            {total === 0 ? (
                <p className="text-sm text-muted-foreground">
                    No subtasks yet.
                </p>
            ) : (
                <ul className="flex flex-col gap-1.5">
                    {task.subtasks.map((subtask) => (
                        <li
                            key={subtask.id}
                            className="flex items-center gap-2"
                            data-testid={`task-subtask-${subtask.id}`}
                        >
                            <Checkbox
                                checked={subtask.is_completed}
                                disabled={
                                    !canEdit ||
                                    subtasks.togglingId === subtask.id
                                }
                                aria-label={`Toggle "${subtask.title}"`}
                                data-testid={`task-subtask-toggle-${subtask.id}`}
                                onCheckedChange={() =>
                                    subtasks.toggleSubtask(subtask.id)
                                }
                            />
                            <span
                                className={cn(
                                    'min-w-0 flex-1 truncate text-sm',
                                    subtask.is_completed &&
                                        'text-muted-foreground line-through',
                                )}
                            >
                                {subtask.title}
                            </span>
                            {canEdit && (
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    className="size-7 shrink-0"
                                    aria-label="Delete subtask"
                                    disabled={
                                        subtasks.deletingId === subtask.id
                                    }
                                    data-testid={`task-subtask-delete-${subtask.id}`}
                                    onClick={() =>
                                        subtasks.deleteSubtask(subtask.id)
                                    }
                                >
                                    <Trash2 className="size-3.5 text-destructive" />
                                </Button>
                            )}
                        </li>
                    ))}
                </ul>
            )}
            {canEdit && (
                <form
                    className="flex items-center gap-2"
                    onSubmit={(event) => {
                        event.preventDefault();
                        subtasks.addSubtask();
                    }}
                >
                    <Label htmlFor="task-subtask-title" className="sr-only">
                        Add a subtask
                    </Label>
                    <Input
                        id="task-subtask-title"
                        placeholder="Add a subtask…"
                        value={subtasks.title}
                        disabled={subtasks.processing}
                        data-testid="task-subtask-title"
                        onChange={(event) =>
                            subtasks.setTitle(event.target.value)
                        }
                    />
                    <Button
                        type="submit"
                        size="sm"
                        variant="outline"
                        disabled={
                            subtasks.processing || subtasks.title.trim() === ''
                        }
                        data-testid="task-subtask-submit"
                    >
                        <Plus className="size-3.5" />
                        {subtasks.processing ? 'Adding…' : 'Add'}
                    </Button>
                </form>
            )}
            <InputError message={subtasks.errors.title} />
        </section>
    );
}
