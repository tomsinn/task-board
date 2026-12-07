import { Head } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { KanbanColumn } from '@/components/board/kanban-column';
import { ProjectSwitcher } from '@/components/board/project-switcher';
import { TaskDetailSheet } from '@/components/board/task-detail-sheet';
import { useKanbanBoard } from '@/hooks/use-kanban-board';
import { findTaskById } from '@/lib/task-form';

export default function BoardShow() {
    const board = useKanbanBoard();
    const [selectedTaskId, setSelectedTaskId] = useState<number | null>(null);

    // Derive the selected task from board columns so the drawer always
    // reflects the freshest server state after Inertia reloads.
    const selectedTask = useMemo(
        () =>
            selectedTaskId === null
                ? null
                : findTaskById(board.columns, selectedTaskId),
        [board.columns, selectedTaskId],
    );

    return (
        <>
            <Head title={`Board — ${board.currentProject.name}`} />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <ProjectSwitcher
                    projects={board.projects}
                    currentProject={board.currentProject}
                />
                <div className="flex flex-1 items-start gap-4 overflow-x-auto pb-4">
                    {board.columns.map((column) => (
                        <KanbanColumn
                            key={column.id}
                            column={column}
                            board={board}
                            onSelectTask={setSelectedTaskId}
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
        </>
    );
}
