import { CalendarDays, CheckSquare, Flag } from 'lucide-react';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { useInitials } from '@/hooks/use-initials';
import {
    isTaskOverdue,
    taskPriorityBadge,
    taskTypeBadge,
} from '@/lib/board-utils';
import { cn } from '@/lib/utils';
import type { BoardTask } from '@/types/board';

type Props = {
    task: BoardTask;
    isCompleted: boolean;
    canDrag: boolean;
    onSelectTask: () => void;
    onDragStart: () => void;
    onDragEnd: () => void;
};

export function TaskCard({
    task,
    isCompleted,
    canDrag,
    onSelectTask,
    onDragStart,
    onDragEnd,
}: Props) {
    const getInitials = useInitials();
    const type = taskTypeBadge(task.type);
    const priority = taskPriorityBadge(task.priority);
    const TypeIcon = type.icon;
    const PriorityIcon = priority.icon;
    const overdue = isTaskOverdue(task.due_date, isCompleted);
    const subtaskTotal = task.subtasks?.length ?? 0;
    const subtaskCompleted =
        task.subtasks?.filter((s) => s.is_completed).length ?? 0;
    const allSubtasksComplete =
        subtaskTotal > 0 && subtaskCompleted === subtaskTotal;

    return (
        <div
            draggable={canDrag}
            onClick={onSelectTask}
            onDragStart={(event) => {
                event.stopPropagation();
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', `task:${task.id}`);
                onDragStart();
            }}
            onDragEnd={onDragEnd}
            data-testid={`task-card-${task.id}`}
            className={cn(
                'cursor-pointer rounded-md border bg-card p-3 shadow-xs transition-colors hover:bg-accent/50',
                canDrag && 'active:cursor-grabbing',
                overdue && 'border-destructive/40',
            )}
        >
            <div className="flex items-center justify-between gap-2">
                <div className="flex min-w-0 items-center gap-1.5">
                    <TypeIcon
                        className={cn('size-3.5 shrink-0', type.className)}
                        aria-label={type.label}
                    />
                    <span className="truncate font-mono text-xs text-muted-foreground">
                        {task.key}
                    </span>
                </div>
                <PriorityIcon
                    className={cn('size-3.5 shrink-0', priority.className)}
                    aria-label={`${priority.label} priority`}
                />
            </div>

            <p className="mt-1.5 line-clamp-2 text-sm font-medium">
                {task.title}
            </p>

            <div className="mt-2 flex items-center justify-between gap-2">
                <div className="flex min-w-0 items-center gap-1.5">
                    {task.epic && (
                        <span className="inline-flex min-w-0 items-center gap-1 rounded bg-muted px-1.5 py-0.5 text-xs text-muted-foreground">
                            <Flag className="size-3 shrink-0" />
                            <span className="truncate">{task.epic.name}</span>
                        </span>
                    )}
                    {task.due_date && (
                        <span
                            className={cn(
                                'inline-flex shrink-0 items-center gap-1 text-xs',
                                overdue
                                    ? 'font-medium text-destructive'
                                    : 'text-muted-foreground',
                            )}
                        >
                            <CalendarDays className="size-3" />
                            {task.due_date}
                        </span>
                    )}
                    {subtaskTotal > 0 && (
                        <span
                            className={cn(
                                'inline-flex shrink-0 items-center gap-1 text-xs',
                                allSubtasksComplete
                                    ? 'font-medium text-emerald-600'
                                    : 'text-muted-foreground',
                            )}
                            data-testid={`task-card-subtasks-${task.id}`}
                        >
                            <CheckSquare className="size-3" />
                            {subtaskCompleted}/{subtaskTotal}
                        </span>
                    )}
                </div>

                {task.assignee && (
                    <Avatar className="size-6">
                        <AvatarFallback className="text-[10px]">
                            {getInitials(task.assignee.name)}
                        </AvatarFallback>
                    </Avatar>
                )}
            </div>
        </div>
    );
}
