import { router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import {
    moveTaskOptimistically,
    reorderColumnsOptimistically,
} from '@/lib/board-utils';
import boardRoutes from '@/routes/board';
import type { PageProps } from '@/types';
import type { BoardColumnItem, BoardPageProps } from '@/types/board';

export type KanbanDragState =
    | { kind: 'task'; taskId: number; fromColumnId: number }
    | { kind: 'column'; columnId: number }
    | null;

export type UseKanbanBoardReturn = {
    projects: BoardPageProps['projects'];
    currentProject: BoardPageProps['currentProject'];
    epics: BoardPageProps['epics'];
    members: BoardPageProps['members'];
    canEdit: boolean;
    columns: BoardColumnItem[];
    dragState: KanbanDragState;
    startTaskDrag: (taskId: number, fromColumnId: number) => void;
    startColumnDrag: (columnId: number) => void;
    endDrag: () => void;
    dropTask: (
        taskId: number,
        targetColumnId: number,
        targetIndex: number,
    ) => void;
    dropColumn: (overColumnId: number) => void;
};

export function useKanbanBoard(): UseKanbanBoardReturn {
    const { projects, currentProject, epics, members, canEdit } = usePage<
        PageProps & BoardPageProps
    >().props;

    const [columns, setColumns] = useState<BoardColumnItem[]>(
        currentProject?.board_columns ?? [],
    );
    const [dragState, setDragState] = useState<KanbanDragState>(null);
    const dragStateRef = useRef<KanbanDragState>(null);

    // Keep local state in sync with the server whenever props change
    // (project switch or a completed reorder request).
    const serializedColumns = JSON.stringify(
        currentProject?.board_columns ?? [],
    );

    useEffect(() => {
        setColumns(JSON.parse(serializedColumns) as BoardColumnItem[]);
    }, [serializedColumns]);

    const updateDragState = (next: KanbanDragState): void => {
        dragStateRef.current = next;
        setDragState(next);
    };

    const persist = (
        nextColumns: BoardColumnItem[],
        url: string,
        payload: Record<string, string | number | number[]>,
    ): void => {
        const snapshot = columns;

        setColumns(nextColumns);
        updateDragState(null);

        router.patch(url, payload, {
            preserveScroll: true,
            onError: () => setColumns(snapshot),
            onFinish: () => updateDragState(null),
        });
    };

    const startTaskDrag = (taskId: number, fromColumnId: number): void => {
        updateDragState({ kind: 'task', taskId, fromColumnId });
    };

    const startColumnDrag = (columnId: number): void => {
        updateDragState({ kind: 'column', columnId });
    };

    const endDrag = (): void => {
        updateDragState(null);
    };

    const dropTask = (
        taskId: number,
        targetColumnId: number,
        targetIndex: number,
    ): void => {
        const currentDrag = dragStateRef.current;

        if (
            currentProject === null ||
            !canEdit ||
            currentDrag?.kind !== 'task'
        ) {
            return;
        }

        persist(
            moveTaskOptimistically(
                columns,
                taskId,
                targetColumnId,
                targetIndex,
            ),
            boardRoutes.tasks.reorder.url({ project: currentProject.id }),
            {
                task_id: taskId,
                board_column_id: targetColumnId,
                position: targetIndex + 1,
            },
        );
    };

    const dropColumn = (overColumnId: number): void => {
        const currentDrag = dragStateRef.current;

        if (
            currentProject === null ||
            !canEdit ||
            currentDrag?.kind !== 'column' ||
            currentDrag.columnId === overColumnId
        ) {
            return;
        }

        const nextColumns = reorderColumnsOptimistically(
            columns,
            currentDrag.columnId,
            overColumnId,
        );

        persist(
            nextColumns,
            boardRoutes.columns.reorder.url({ project: currentProject.id }),
            { column_ids: nextColumns.map((column) => column.id) },
        );
    };

    return {
        projects,
        currentProject,
        epics,
        members,
        canEdit,
        columns,
        dragState,
        startTaskDrag,
        startColumnDrag,
        endDrag,
        dropTask,
        dropColumn,
    };
}
