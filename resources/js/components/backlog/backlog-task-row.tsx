import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { useInitials } from '@/hooks/use-initials';
import { taskPriorityBadge, taskTypeBadge } from '@/lib/board-utils';
import { cn } from '@/lib/utils';
import type { BoardColumnItem, BoardTask } from '@/types/board';
import type { SprintItem } from '@/types/sprint';

/** Sentinel value for the "Backlog" option in the sprint select. */
export const BACKLOG_VALUE = 'backlog';

type Props = {
    task: BoardTask;
    columns: BoardColumnItem[];
    sprintOptions: SprintItem[];
    canEdit: boolean;
    onAssign: (taskId: number, sprintId: number | null) => void;
};

/**
 * Compact task row used in the backlog sprint sections: type/priority
 * icons, key, title, column badge, assignee initials, and a select to
 * move the task between the backlog and any sprint.
 */
export function BacklogTaskRow({
    task,
    columns,
    sprintOptions,
    canEdit,
    onAssign,
}: Props) {
    const getInitials = useInitials();
    const type = taskTypeBadge(task.type);
    const priority = taskPriorityBadge(task.priority);
    const TypeIcon = type.icon;
    const PriorityIcon = priority.icon;
    const column = columns.find((item) => item.id === task.board_column_id);

    const handleSprintChange = (value: string): void => {
        onAssign(task.id, value === BACKLOG_VALUE ? null : Number(value));
    };

    return (
        <div
            className="flex items-center gap-2 rounded-md border bg-card px-3 py-2"
            data-testid={`backlog-task-${task.id}`}
        >
            <TypeIcon
                className={cn('size-3.5 shrink-0', type.className)}
                aria-label={type.label}
            />
            <PriorityIcon
                className={cn('size-3.5 shrink-0', priority.className)}
                aria-label={`${priority.label} priority`}
            />
            <span className="shrink-0 font-mono text-xs text-muted-foreground">
                {task.key}
            </span>
            <span className="min-w-0 flex-1 truncate text-sm font-medium">
                {task.title}
            </span>
            {column && (
                <span className="hidden shrink-0 rounded bg-muted px-1.5 py-0.5 text-xs text-muted-foreground sm:inline">
                    {column.name}
                </span>
            )}
            {task.assignee && (
                <Avatar className="size-6 shrink-0">
                    <AvatarFallback className="text-[10px]">
                        {getInitials(task.assignee.name)}
                    </AvatarFallback>
                </Avatar>
            )}
            {canEdit && (
                <Select
                    value={
                        task.sprint_id === null
                            ? BACKLOG_VALUE
                            : String(task.sprint_id)
                    }
                    onValueChange={handleSprintChange}
                >
                    <SelectTrigger
                        size="sm"
                        className="w-40 shrink-0"
                        data-testid={`backlog-task-sprint-${task.id}`}
                    >
                        <SelectValue placeholder="Sprint" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value={BACKLOG_VALUE}>Backlog</SelectItem>
                        {sprintOptions.map((sprint) => (
                            <SelectItem
                                key={sprint.id}
                                value={String(sprint.id)}
                            >
                                <span className="truncate">{sprint.name}</span>
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            )}
        </div>
    );
}
