import { Head, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { BoardEmptyState } from '@/components/board/board-empty-state';
import { BoardFilterBar } from '@/components/board/board-filter-bar';
import { CreateTaskSheet } from '@/components/board/create-task-sheet';
import { KanbanColumn } from '@/components/board/kanban-column';
import { ProjectSwitcher } from '@/components/board/project-switcher';
import { TaskDetailSheet } from '@/components/board/task-detail-sheet';
import { Button } from '@/components/ui/button';
import { useKanbanBoard } from '@/hooks/use-kanban-board';
import {
    DEFAULT_BOARD_FILTERS,
    filterBoardColumns,
    hasActiveBoardFilters,
} from '@/lib/board-utils';
import { findTaskById } from '@/lib/task-form';
import type { PageProps } from '@/types';
import type { BoardFilters } from '@/types/board';
import boardRoutes from '@/routes/board';

export default function BoardShow() {
    const board = useKanbanBoard();
    const currentUserId = usePage<PageProps>().props.auth?.user?.id ?? null;
    const [selectedTaskId, setSelectedTaskId] = useState<number | null>(null);
    const [createOpen, setCreateOpen] = useState(false);
    const [createColumnId, setCreateColumnId] = useState<number | null>(null);
    const [filters, setFilters] = useState<BoardFilters>(DEFAULT_BOARD_FILTERS);

    // Drag-and-drop positions refer to full-column indices, so editing is
    // disabled while quick filters are active.
    const canDrag = board.canEdit && !hasActiveBoardFilters(filters);

    const visibleColumns = useMemo(
        () => filterBoardColumns(board.columns, filters, currentUserId),
        [board.columns, filters, currentUserId],
    );

    // Derive the selected task from board columns so the drawer always
    // reflects the freshest server state after Inertia reloads.
    const selectedTask = useMemo(
        () =>
            selectedTaskId === null
                ? null
                : findTaskById(board.columns, selectedTaskId),
        [board.columns, selectedTaskId],
    );

    const openCreateSheet = (columnId: number | null): void => {
        setCreateColumnId(columnId);
        setCreateOpen(true);
    };

    if (board.currentProject === null) {
        return (
            <>
                <Head title="Board" />
                <BoardEmptyState />
            </>
        );
    }

    return (
        <>
            <Head title={`Board — ${board.currentProject.name}`} />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <div className="flex items-center gap-2">
                    <ProjectSwitcher
                        projects={board.projects}
                        currentProject={board.currentProject}
                    />
                    {board.canEdit && (
                        <Button
                            variant="outline"
                            onClick={() => openCreateSheet(null)}
                            data-testid="board-create-task"
                        >
                            + Create task
                        </Button>
                    )}
                </div>
                <BoardFilterBar
                    filters={filters}
                    onChange={setFilters}
                    members={board.members}
                    epics={board.epics}
                />
                <div className="flex flex-1 items-start gap-4 overflow-x-auto pb-4">
                    {visibleColumns.map((column) => (
                        <KanbanColumn
                            key={column.id}
                            column={column}
                            board={board}
                            canEdit={canDrag}
                            onSelectTask={setSelectedTaskId}
                            onAddTask={() => openCreateSheet(column.id)}
                        />
                    ))}
                </div>
            </div>
            {selectedTask !== null && (
                <TaskDetailSheet
                    projectId={board.currentProject.id}
                    task={selectedTask}
                    board={board}
                    onClose={() => setSelectedTaskId(null)}
                />
            )}
            {createOpen && (
                <CreateTaskSheet
                    project={board.currentProject}
                    board={board}
                    defaultColumnId={createColumnId}
                    open={createOpen}
                    onClose={() => setCreateOpen(false)}
                />
            )}
        </>
    );
}

BoardShow.layout = {
    breadcrumbs: [
        {
            title: 'Board',
            href: boardRoutes.show.url(),
        },
    ],
};
