import { useEffect, useRef, useState, type DragEvent } from 'react';
import { Settings } from 'lucide-react';
import { TaskCard } from '@/components/board/task-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import type { UseKanbanBoardReturn } from '@/hooks/use-kanban-board';
import {
    columnColorDotClass,
    getWipStatus,
    wipBadgeClass,
} from '@/lib/board-utils';
import { cn } from '@/lib/utils';
import type { BoardColumnItem } from '@/types/board';

type Props = {
    column: BoardColumnItem;
    board: UseKanbanBoardReturn;
    /** Overrides board.canEdit for drag-and-drop (e.g. while filters are active). */
    canEdit?: boolean;
    canDragTasks?: boolean;
    canDragColumns?: boolean;
    canCreateTask?: boolean;
    /** Enables the column settings (gear) button for board managers. */
    canManageColumns?: boolean;
    onSelectTask: (taskId: number) => void;
    onAddTask: () => void;
    onManageColumn?: () => void;
};

function DropIndicator() {
    return (
        <div className="pointer-events-none absolute -top-1.5 right-0 left-0 z-10 flex items-center">
            <span className="-ml-0.5 size-2 shrink-0 rounded-full bg-primary" />
            <div className="h-0.5 flex-1 rounded bg-primary" />
            <span className="-mr-0.5 size-2 shrink-0 rounded-full bg-primary" />
        </div>
    );
}

export function KanbanColumn({
    column,
    board,
    canEdit: canEditOverride,
    canDragTasks: canDragTasksProp,
    canDragColumns: canDragColumnsProp,
    canCreateTask: canCreateTaskProp,
    canManageColumns = false,
    onSelectTask,
    onAddTask,
    onManageColumn,
}: Props) {
    const [overIndex, setOverIndex] = useState<number | null>(null);
    const [isColumnOver, setIsColumnOver] = useState(false);
    const cardRefs = useRef<Array<HTMLDivElement | null>>([]);

    const { canEdit: boardCanEdit, dragState } = board;
    const fallbackCanEdit = canEditOverride ?? boardCanEdit;
    const canDragTasks = canDragTasksProp ?? fallbackCanEdit;
    const canDragColumns = canDragColumnsProp ?? fallbackCanEdit;
    const canCreateTask = canCreateTaskProp ?? fallbackCanEdit;

    const draggingTask = dragState?.kind === 'task' ? dragState : null;
    const draggingColumn = dragState?.kind === 'column' ? dragState : null;
    const isDragActive =
        dragState !== null &&
        !(draggingColumn !== null && draggingColumn.columnId === column.id);

    useEffect(() => {
        if (draggingTask === null) {
            setOverIndex(null);
        }
        if (draggingColumn === null) {
            setIsColumnOver(false);
        }
    }, [draggingTask, draggingColumn]);

    const wipStatus = getWipStatus(column.tasks.length, column.wip_limit);

    const resolveDropIndex = (clientY: number): number => {
        for (let i = 0; i < column.tasks.length; i++) {
            const el = cardRefs.current[i];

            if (!el) {
                continue;
            }

            const rect = el.getBoundingClientRect();

            if (clientY < rect.top + rect.height / 2) {
                return i;
            }
        }

        return column.tasks.length;
    };

    const handleColumnDragOver = (event: DragEvent<HTMLDivElement>): void => {
        if (draggingTask !== null && !canDragTasks) {
            return;
        }
        if (draggingColumn !== null && !canDragColumns) {
            return;
        }
        if (!canDragTasks && !canDragColumns) {
            return;
        }

        event.preventDefault();
        event.dataTransfer.dropEffect = 'move';

        if (!isDragActive) {
            return;
        }

        if (draggingTask !== null) {
            const nextIndex = resolveDropIndex(event.clientY);
            setOverIndex((prev) => (prev === nextIndex ? prev : nextIndex));
        } else if (draggingColumn !== null) {
            setIsColumnOver(true);
        }
    };

    const handleColumnDragLeave = (event: DragEvent<HTMLDivElement>): void => {
        if (!event.currentTarget.contains(event.relatedTarget as Node | null)) {
            setOverIndex(null);
            setIsColumnOver(false);
        }
    };

    const handleDrop = (event: DragEvent<HTMLDivElement>): void => {
        event.preventDefault();
        event.stopPropagation();

        const targetIndex =
            draggingTask !== null
                ? (overIndex ?? resolveDropIndex(event.clientY))
                : column.tasks.length;
        const raw = event.dataTransfer.getData('text/plain');

        if (draggingTask !== null && canDragTasks) {
            board.dropTask(draggingTask.taskId, column.id, targetIndex);
        } else if (raw.startsWith('task:') && canDragTasks) {
            const taskId = Number(raw.slice('task:'.length));

            if (Number.isFinite(taskId)) {
                board.dropTask(taskId, column.id, targetIndex);
            }
        } else if (draggingColumn !== null && canDragColumns) {
            board.dropColumn(column.id);
        } else if (raw.startsWith('column:') && canDragColumns) {
            const columnId = Number(raw.slice('column:'.length));

            if (Number.isFinite(columnId)) {
                board.dropColumn(column.id);
            }
        }

        setOverIndex(null);
        setIsColumnOver(false);
    };

    const activeOverIndex = draggingTask !== null ? overIndex : null;
    const isDropTarget =
        activeOverIndex !== null || (draggingColumn !== null && isColumnOver);

    return (
        <div
            className={cn(
                'flex w-72 shrink-0 flex-col rounded-lg border bg-muted/40 transition-colors',
                isDropTarget &&
                    'border-primary/60 bg-primary/5 ring-2 ring-primary/20',
            )}
            onDragOver={handleColumnDragOver}
            onDragLeave={handleColumnDragLeave}
            onDrop={handleDrop}
            data-testid={`kanban-column-${column.id}`}
        >
            <div
                draggable={canDragColumns}
                onDragStart={(event) => {
                    if (!canDragColumns) {
                        event.preventDefault();
                        return;
                    }
                    event.dataTransfer.effectAllowed = 'move';
                    event.dataTransfer.setData(
                        'text/plain',
                        `column:${column.id}`,
                    );
                    board.startColumnDrag(column.id);
                }}
                onDragEnd={board.endDrag}
                className={cn(
                    'flex items-center gap-2 px-3 py-2.5',
                    canDragColumns && 'cursor-grab active:cursor-grabbing',
                )}
            >
                <span
                    className={cn(
                        'size-2.5 shrink-0 rounded-full',
                        columnColorDotClass[column.color] ?? 'bg-gray-400',
                    )}
                />
                <h3 className="truncate text-sm font-semibold">
                    {column.name}
                </h3>
                <Badge
                    variant="secondary"
                    className={cn(
                        'ml-auto font-mono text-xs',
                        wipBadgeClass(wipStatus),
                    )}
                >
                    {column.tasks.length}
                    {column.wip_limit !== null ? ` / ${column.wip_limit}` : ''}
                </Badge>
                {canManageColumns && onManageColumn !== undefined && (
                    <Button
                        variant="ghost"
                        size="icon"
                        className="size-7 shrink-0 text-muted-foreground hover:text-foreground"
                        title="Column settings"
                        aria-label={`Configure ${column.name} column`}
                        draggable={false}
                        onMouseDown={(event) => event.stopPropagation()}
                        onClick={(event) => {
                            event.stopPropagation();
                            onManageColumn();
                        }}
                        data-testid={`kanban-column-settings-${column.id}`}
                    >
                        <Settings />
                    </Button>
                )}
            </div>

            <div className="relative flex min-h-24 flex-1 flex-col gap-2 px-2 pb-2">
                {column.tasks.map((task, index) => (
                    <div
                        key={task.id}
                        ref={(el) => {
                            cardRefs.current[index] = el;
                        }}
                        className={cn(
                            'relative transition-opacity',
                            draggingTask?.taskId === task.id && 'opacity-40',
                        )}
                    >
                        {activeOverIndex === index && <DropIndicator />}
                        <TaskCard
                            task={task}
                            isCompleted={column.is_completed}
                            canDrag={canDragTasks}
                            onSelectTask={() => onSelectTask(task.id)}
                            onDragStart={() =>
                                board.startTaskDrag(task.id, column.id)
                            }
                            onDragEnd={() => {
                                board.endDrag();
                                setOverIndex(null);
                            }}
                        />
                    </div>
                ))}
                {activeOverIndex !== null &&
                    activeOverIndex === column.tasks.length && (
                        <div className="relative">
                            <DropIndicator />
                        </div>
                    )}
                {canCreateTask && (
                    <Button
                        variant="ghost"
                        size="sm"
                        className="mt-1 justify-start text-muted-foreground"
                        onClick={onAddTask}
                        data-testid={`kanban-add-task-${column.id}`}
                    >
                        + Add task
                    </Button>
                )}
            </div>
        </div>
    );
}
