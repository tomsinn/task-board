import { Head } from '@inertiajs/react';
import { KanbanColumn } from '@/components/board/kanban-column';
import { ProjectSwitcher } from '@/components/board/project-switcher';
import { useKanbanBoard } from '@/hooks/use-kanban-board';
import boardRoutes from '@/routes/board';

export default function BoardShow() {
    const board = useKanbanBoard();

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
                        />
                    ))}
                </div>
            </div>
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