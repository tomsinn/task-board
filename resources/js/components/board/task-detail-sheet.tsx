import { useState } from 'react';
import { Trash2 } from 'lucide-react';
import { TaskDetailForm } from '@/components/board/task-detail-form';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { useInitials } from '@/hooks/use-initials';
import {
    useTaskDetail,
    type UseTaskDetailReturn,
} from '@/hooks/use-task-detail';
import type { UseKanbanBoardReturn } from '@/hooks/use-kanban-board';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import type { BoardTask } from '@/types/board';

type Props = {
    task: BoardTask;
    board: UseKanbanBoardReturn;
    onClose: () => void;
};

/**
 * Slide-over drawer for inspecting and editing a single board task.
 * Thin shell: header (key badge, reporter) + delete confirmation + form.
 */
export function TaskDetailSheet({ task, board, onClose }: Props) {
    const [confirmingDelete, setConfirmingDelete] = useState(false);
    const getInitials = useInitials();

    // Only mounted when a project is selected (the board page renders the
    // empty state instead), so currentProject is always present here.
    if (board.currentProject === null) {
        return null;
    }

    const detail: UseTaskDetailReturn = useTaskDetail(
        task,
        board.currentProject.id,
    );

    const handleDelete = (): void => {
        detail.deleteTask(() => onClose());
    };

    return (
        <Sheet
            open
            onOpenChange={(open) => {
                if (!open) {
                    onClose();
                }
            }}
        >
            <SheetContent
                className="flex w-full flex-col gap-0 overflow-y-auto p-0 sm:max-w-lg"
                data-testid="task-detail-sheet"
            >
                <SheetHeader className="gap-3 border-b p-4">
                    <div className="flex items-center justify-between gap-2">
                        <div className="flex items-center gap-2">
                            <Badge variant="secondary" className="font-mono">
                                {task.key}
                            </Badge>
                            <SheetTitle className="truncate text-base">
                                {task.title}
                            </SheetTitle>
                        </div>
                        {board.canEdit && !confirmingDelete && (
                            <Button
                                variant="ghost"
                                size="icon"
                                aria-label="Delete task"
                                onClick={() => setConfirmingDelete(true)}
                            >
                                <Trash2 className="text-destructive" />
                            </Button>
                        )}
                    </div>

                    <SheetDescription className="flex items-center gap-2">
                        Reported by
                        {task.reporter && (
                            <Avatar className="size-5">
                                <AvatarFallback className="text-[9px]">
                                    {getInitials(task.reporter.name)}
                                </AvatarFallback>
                            </Avatar>
                        )}
                        <span className="font-medium text-foreground">
                            {task.reporter?.name ?? 'Unknown'}
                        </span>
                    </SheetDescription>

                    {confirmingDelete && (
                        <div className="flex items-center justify-between gap-2 rounded-md border border-destructive/40 bg-destructive/5 p-2">
                            <p className="text-sm text-destructive">
                                Delete this task permanently?
                            </p>
                            <div className="flex gap-2">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    disabled={detail.processing}
                                    onClick={() => setConfirmingDelete(false)}
                                >
                                    Cancel
                                </Button>
                                <Button
                                    variant="destructive"
                                    size="sm"
                                    disabled={detail.processing}
                                    data-testid="task-detail-delete-confirm"
                                    onClick={handleDelete}
                                >
                                    {detail.processing ? 'Deleting…' : 'Delete'}
                                </Button>
                            </div>
                        </div>
                    )}
                </SheetHeader>

                <TaskDetailForm
                    columns={board.columns}
                    epics={board.epics}
                    members={board.members}
                    canEdit={board.canEdit}
                    values={detail.values}
                    errors={detail.errors}
                    processing={detail.processing}
                    setValue={detail.setValue}
                    onSubmit={() => detail.submitUpdate()}
                    submitLabel="Save changes"
                    canSubmit={detail.isDirty}
                />
            </SheetContent>
        </Sheet>
    );
}
