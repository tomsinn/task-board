import { TaskDetailForm } from '@/components/board/task-detail-form';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { useCreateTask } from '@/hooks/use-create-task';
import type { UseKanbanBoardReturn } from '@/hooks/use-kanban-board';
import type { BoardProject } from '@/types/board';

type Props = {
    project: BoardProject;
    board: UseKanbanBoardReturn;
    defaultColumnId: number | null;
    open: boolean;
    onClose: () => void;
};

/**
 * Slide-over drawer for quickly creating a task, optionally pre-filled
 * with the column the user clicked "+ Add task" in.
 */
export function CreateTaskSheet({
    project,
    board,
    defaultColumnId,
    open,
    onClose,
}: Props) {
    const create = useCreateTask(project.id, defaultColumnId, open);

    const handleSubmit = (): void => {
        create.submitCreate(() => onClose());
    };

    return (
        <Sheet
            open={open}
            onOpenChange={(nextOpen) => {
                if (!nextOpen) {
                    onClose();
                }
            }}
        >
            <SheetContent
                className="flex w-full flex-col gap-0 overflow-y-auto p-0 sm:max-w-lg"
                data-testid="create-task-sheet"
            >
                <SheetHeader className="gap-1 border-b p-4">
                    <SheetTitle className="text-base">Create task</SheetTitle>
                    <SheetDescription>
                        Add a new task to {project.name}.
                    </SheetDescription>
                </SheetHeader>

                <TaskDetailForm
                    columns={board.columns}
                    epics={board.epics}
                    members={board.members}
                    canEdit={board.canEdit}
                    values={create.values}
                    errors={create.errors}
                    processing={create.processing}
                    setValue={create.setValue}
                    onSubmit={handleSubmit}
                    submitLabel="Create task"
                    canSubmit={create.canSubmit}
                />
            </SheetContent>
        </Sheet>
    );
}
