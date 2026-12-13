import { Head, usePage } from '@inertiajs/react';
import { useCallback, useMemo, useState } from 'react';
import { BoardColumnFormDialog } from '@/components/board/board-column-form-dialog';
import { BoardEmptyState } from '@/components/board/board-empty-state';
import { BoardFilterBar } from '@/components/board/board-filter-bar';
import { BoardNavToggle } from '@/components/board/board-nav-toggle';
import { CreateTaskSheet } from '@/components/board/create-task-sheet';
import { KanbanColumn } from '@/components/board/kanban-column';
import { ProjectSwitcher } from '@/components/board/project-switcher';
import { TaskDetailSheet } from '@/components/board/task-detail-sheet';
import { Button } from '@/components/ui/button';
import { useBoardShortcuts } from '@/hooks/use-board-shortcuts';
import { useKanbanBoard } from '@/hooks/use-kanban-board';
import {
    DEFAULT_BOARD_FILTERS,
    filterBoardColumns,
    hasActiveBoardFilters,
} from '@/lib/board-utils';
import {
    filterColumnsBySprint,
    formatSprintDateRange,
} from '@/lib/sprint-utils';
import { findTaskById } from '@/lib/task-form';
import boardRoutes from '@/routes/board';
import type { PageProps } from '@/types';
import type { BoardFilters, BoardPageProps } from '@/types/board';

export default function BoardShow() {
    const board = useKanbanBoard();
    const pageProps = usePage<PageProps & BoardPageProps>().props;
    const currentUserId = pageProps.auth?.user?.id ?? null;
    const can = pageProps.can ?? {
        createTask: board.canEdit,
        updateTask: board.canEdit,
        deleteTask: board.canEdit,
        manageBoard: board.canEdit,
    };

    const [selectedTaskId, setSelectedTaskId] = useState<number | null>(null);
    const [createOpen, setCreateOpen] = useState(false);
    const [createColumnId, setCreateColumnId] = useState<number | null>(null);
    const [columnDialogOpen, setColumnDialogOpen] = useState(false);
    const [editingColumnId, setEditingColumnId] = useState<number | null>(null);
    const [filters, setFilters] = useState<BoardFilters>(DEFAULT_BOARD_FILTERS);
    const [activeSprintOnly, setActiveSprintOnly] = useState(false);

    const activeSprint = board.currentProject?.active_sprint ?? null;
    const isUnfiltered = !hasActiveBoardFilters(filters) && !activeSprintOnly;

    // Drag-and-drop positions refer to full-column indices, so dragging is
    // disabled while quick filters or sprint filtering are active.
    const canDragTasks = can.updateTask && isUnfiltered;
    const canDragColumns = can.manageBoard && isUnfiltered;

    const visibleColumns = useMemo(() => {
        const filtered = filterBoardColumns(
            board.columns,
            filters,
            currentUserId,
        );

        if (activeSprint === null || !activeSprintOnly) {
            return filtered;
        }

        return filterColumnsBySprint(filtered, activeSprint.id);
    }, [board.columns, filters, currentUserId, activeSprint, activeSprintOnly]);

    // Derive the selected task from board columns so the drawer always
    // reflects the freshest server state after Inertia reloads.
    const selectedTask = useMemo(
        () =>
            selectedTaskId === null
                ? null
                : findTaskById(board.columns, selectedTaskId),
        [board.columns, selectedTaskId],
    );

    // Look the edited column up by id so the dialog reflects the freshest
    // server state after Inertia reloads.
    const editingColumn = useMemo(
        () =>
            editingColumnId === null
                ? null
                : (board.columns.find(
                      (column) => column.id === editingColumnId,
                  ) ?? null),
        [board.columns, editingColumnId],
    );

    const openColumnDialog = useCallback(
        (columnId: number | null): void => {
            if (!can.manageBoard) {
                return;
            }

            setEditingColumnId(columnId);
            setColumnDialogOpen(true);
        },
        [can.manageBoard],
    );

    const openCreateSheet = useCallback(
        (columnId: number | null): void => {
            if (!can.createTask) {
                return;
            }

            setCreateColumnId(columnId);
            setCreateOpen(true);
        },
        [can.createTask],
    );

    const handleShortcutCreateTask = useCallback((): void => {
        openCreateSheet(null);
    }, [openCreateSheet]);

    // "C" opens the create task sheet while the user can create tasks.
    useBoardShortcuts({
        canEdit: can.createTask,
        isBlocked: createOpen || selectedTask !== null || columnDialogOpen,
        onCreateTask: handleShortcutCreateTask,
    });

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
                    <BoardNavToggle
                        boardUrl={boardRoutes.show.url({
                            project: board.currentProject.id,
                        })}
                        backlogUrl={boardRoutes.backlog.url({
                            project: board.currentProject.id,
                        })}
                        active="board"
                    />
                    {can.createTask && (
                        <Button
                            variant="outline"
                            onClick={() => openCreateSheet(null)}
                            title="Create task (C)"
                            data-testid="board-create-task"
                        >
                            + Create task
                        </Button>
                    )}
                    {can.manageBoard && (
                        <Button
                            variant="outline"
                            onClick={() => openColumnDialog(null)}
                            data-testid="board-add-column"
                        >
                            + Add column
                        </Button>
                    )}
                </div>
                {activeSprint !== null && (
                    <div
                        className="flex flex-wrap items-center gap-3 rounded-lg border bg-card p-3"
                        data-testid="active-sprint-banner"
                    >
                        <div className="min-w-0 flex-1">
                            <p className="text-sm font-semibold">
                                {activeSprint.name}
                            </p>
                            <p className="text-xs text-muted-foreground">
                                {formatSprintDateRange(
                                    activeSprint.starts_at,
                                    activeSprint.ends_at,
                                )}
                                {activeSprint.goal !== null &&
                                    ` · ${activeSprint.goal}`}
                            </p>
                        </div>
                        <div className="flex shrink-0 items-center gap-1">
                            <Button
                                size="sm"
                                variant={
                                    activeSprintOnly ? 'secondary' : 'outline'
                                }
                                onClick={() => setActiveSprintOnly(true)}
                                data-testid="sprint-filter-active"
                            >
                                Active sprint only
                            </Button>
                            <Button
                                size="sm"
                                variant={
                                    activeSprintOnly ? 'outline' : 'secondary'
                                }
                                onClick={() => setActiveSprintOnly(false)}
                                data-testid="sprint-filter-all"
                            >
                                All tasks
                            </Button>
                        </div>
                    </div>
                )}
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
                            canDragTasks={canDragTasks}
                            canDragColumns={canDragColumns}
                            canCreateTask={can.createTask}
                            canManageColumns={can.manageBoard}
                            onSelectTask={setSelectedTaskId}
                            onAddTask={() => openCreateSheet(column.id)}
                            onManageColumn={() => openColumnDialog(column.id)}
                        />
                    ))}
                </div>
            </div>
            {selectedTask !== null && (
                <TaskDetailSheet
                    projectId={board.currentProject.id}
                    task={selectedTask}
                    board={board}
                    canUpdateTask={can.updateTask}
                    canDeleteTask={can.deleteTask}
                    onClose={() => setSelectedTaskId(null)}
                />
            )}
            {createOpen && can.createTask && (
                <CreateTaskSheet
                    project={board.currentProject}
                    board={board}
                    defaultColumnId={createColumnId}
                    open={createOpen}
                    onClose={() => setCreateOpen(false)}
                />
            )}
            {can.manageBoard && columnDialogOpen && (
                <BoardColumnFormDialog
                    projectId={board.currentProject.id}
                    open={columnDialogOpen}
                    onOpenChange={(open) => {
                        setColumnDialogOpen(open);

                        if (!open) {
                            setEditingColumnId(null);
                        }
                    }}
                    column={editingColumn}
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
