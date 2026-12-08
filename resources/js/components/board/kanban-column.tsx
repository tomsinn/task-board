import { useEffect, useState, type DragEvent } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { TaskCard } from '@/components/board/task-card';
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
    onSelectTask: (taskId: number) => void;
    onAddTask: () => void;
};

export function KanbanColumn({
                                 column,
                                 board,
                                 canEdit: canEditOverride,
                                 onSelectTask,
                                 onAddTask,
                             }: Props) {
    const [overIndex, setOverIndex] = useState<number | null>(null);

    const { canEdit: boardCanEdit, dragState } = board;
    const canEdit = canEditOverride ?? boardCanEdit;
    const draggingTask = dragState?.kind === 'task' ? dragState : null;
    const isDragActive =
        dragState !== null &&
        !(dragState.kind === 'column' && dragState.columnId === column.id);

    // Ensure stale drop indicators in source/visited columns clear when any drag ends.
    useEffect(() => {
        if (draggingTask === null) {
            setOverIndex(null);
        }
    }, [draggingTask]);

    const wipStatus = getWipStatus(column.tasks.length, column.wip_limit);

    const handleColumnDragOver = (event: DragEvent<HTMLDivElement>): void => {
        if (!isDragActive) {
            return;
        }

        event.preventDefault();

        if (draggingTask !== null && event.target === event.currentTarget) {
            setOverIndex(column.tasks.length);
        }
    };

    const handleColumnDragLeave = (event: DragEvent<HTMLDivElement>): void => {
        if (!event.currentTarget.contains(event.relatedTarget as Node | null)) {
            setOverIndex(null);
        }
    };

    const handleCardDragOver = (
        event: DragEvent<HTMLDivElement>,
        index: number,
    ): void => {
        if (draggingTask === null) {
            return;
        }

        event.preventDefault();

        const rect = event.currentTarget.getBoundingClientRect();
        const before = event.clientY < rect.top + rect.height / 2;

        setOverIndex(before ? index : index + 1);
    };

    const handleDrop = (event: DragEvent<HTMLDivElement>): void => {
        event.preventDefault();
        event.stopPropagation();

        if (draggingTask !== null) {
            board.dropTask(
                draggingTask.taskId,
                column.id,
                overIndex ?? column.tasks.length,
            );
        } else if (dragState?.kind === 'column') {
            board.dropColumn(column.id);
        }

        setOverIndex(null);
    };

    const activeOverIndex = draggingTask !== null ? overIndex : null;

    return (
        <div
            className="flex w-72 shrink-0 flex-col rounded-lg border bg-muted/40"
            onDragOver={handleColumnDragOver}
            onDragLeave={handleColumnDragLeave}
            onDrop={handleDrop}
            data-testid={`kanban-column-${column.id}`}
        >
            <div
                draggable={canEdit}
                onDragStart={() => board.startColumnDrag(column.id)}
                onDragEnd={board.endDrag}
                className={cn(
                    'flex items-center gap-2 px-3 py-2.5',
                    canEdit && 'cursor-grab active:cursor-grabbing',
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
            </div>

            <div className="flex min-h-24 flex-1 flex-col gap-2 px-2 pb-2">
                {column.tasks.map((task, index) => (
                    <div
                        key={task.id}
                        onDragOver={(event) => handleCardDragOver(event, index)}
                    >
                        {activeOverIndex === index && (
                            <div className="mb-2 h-0.5 rounded bg-primary" />
                        )}
                        <TaskCard
                            task={task}
                            isCompleted={column.is_completed}
                            canDrag={canEdit}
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
                        <div className="h-0.5 rounded bg-primary" />
                    )}
                {canEdit && (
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
