import { Head } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { CreateTaskSheet } from '@/components/board/create-task-sheet';
import { KanbanColumn } from '@/components/board/kanban-column';
import { ProjectSwitcher } from '@/components/board/project-switcher';
import { TaskDetailSheet } from '@/components/board/task-detail-sheet';
import { Button } from '@/components/ui/button';
import { useKanbanBoard } from '@/hooks/use-kanban-board';
import { findTaskById } from '@/lib/task-form';

export default function BoardShow() {
    const board = useKanbanBoard();
    const [selectedTaskId, setSelectedTaskId] = useState<number | null>(null);
    const [createOpen, setCreateOpen] = useState(false);
    const [createColumnId, setCreateColumnId] = useState<number | null>(null);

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
                <div className="flex flex-1 items-start gap-4 overflow-x-auto pb-4">
                    {board.columns.map((column) => (
                        <KanbanColumn
                            key={column.id}
                            column={column}
                            board={board}
                            onSelectTask={setSelectedTaskId}
                            onAddTask={() => openCreateSheet(column.id)}
                        />
                    ))}
                </div>
            </div>
            {selectedTask !== null && (
                <TaskDetailSheet
                    task={selectedTask}
                    board={board}
                    onClose={() => setSelectedTaskId(null)}
                />
            )}
            {createOpen && (
                <CreateTaskSheet
                    board={board}
                    defaultColumnId={createColumnId}
                    open={createOpen}
                    onClose={() => setCreateOpen(false)}
                />
            )}
        </>
    );
}
