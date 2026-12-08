import { useEffect, useRef, useState, type DragEvent } from 'react';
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
    const cardRefs = useRef<Array<HTMLDivElement | null>>([]);

    const { canEdit: boardCanEdit, dragState } = board;
    const canEdit = canEditOverride ?? boardCanEdit;
    const draggingTask = dragState?.kind === 'task' ? dragState : null;
    const isDragActive =
        dragState !== null &&
        !(dragState.kind === 'column' && dragState.columnId === column.id);

    useEffect(() => {
        if (draggingTask === null) {
            setOverIndex(null);
        }
    }, [draggingTask]);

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
        if (!canEdit) {
            return;
        }

        event.preventDefault();
        event.dataTransfer.dropEffect = 'move';

        if (isDragActive && draggingTask !== null) {
            const nextIndex = resolveDropIndex(event.clientY);
            setOverIndex((prev) => (prev === nextIndex ? prev : nextIndex));
        }
    };

    const handleColumnDragLeave = (event: DragEvent<HTMLDivElement>): void => {
        if (!event.currentTarget.contains(event.relatedTarget as Node | null)) {
            setOverIndex(null);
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

        if (draggingTask !== null) {
            board.dropTask(draggingTask.taskId, column.id, targetIndex);
        } else if (raw.startsWith('task:')) {
            const taskId = Number(raw.slice('task:'.length));

            if (Number.isFinite(taskId)) {
                board.dropTask(taskId, column.id, targetIndex);
            }
        } else if (dragState?.kind === 'column') {
            board.dropColumn(column.id);
        } else if (raw.startsWith('column:')) {
            const columnId = Number(raw.slice('column:'.length));

            if (Number.isFinite(columnId)) {
                board.dropColumn(column.id);
            }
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
                onDragStart={(event) => {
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

            <div className="relative flex min-h-24 flex-1 flex-col gap-2 px-2 pb-2">
                {column.tasks.map((task, index) => (
                    <div
                        key={task.id}
                        ref={(el) => {
                            cardRefs.current[index] = el;
                        }}
                        className="relative"
                    >
                        {activeOverIndex === index && (
                            <div className="pointer-events-none absolute -top-1.5 right-0 left-0 z-10 h-0.5 rounded bg-primary" />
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
                        <div className="relative">
                            <div className="pointer-events-none absolute -top-1.5 right-0 left-0 z-10 h-0.5 rounded bg-primary" />
                        </div>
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
