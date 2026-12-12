import { Trash2 } from 'lucide-react';
import { useState } from 'react';
import { TaskActivityTimeline } from '@/components/board/task-activity-timeline';
import { TaskCommentsSection } from '@/components/board/task-comments-section';
import { TaskDetailForm } from '@/components/board/task-detail-form';
import { TaskSubtasksSection } from '@/components/board/task-subtasks-section';
import { TaskTimeTrackingSection } from '@/components/time-tracking/task-time-tracking-section';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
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
import type { UseKanbanBoardReturn } from '@/hooks/use-kanban-board';
import {
    useTaskDetail,
    type UseTaskDetailReturn,
} from '@/hooks/use-task-detail';
import type { BoardTask } from '@/types/board';

type Props = {
    projectId: number;
    task: BoardTask;
    board: UseKanbanBoardReturn;
    canUpdateTask?: boolean;
    canDeleteTask?: boolean;
    onClose: () => void;
};

/**
 * Slide-over drawer for inspecting and editing a single board task.
 * Thin shell: header (key badge, reporter) + delete confirmation + form.
 */
export function TaskDetailSheet({
                                    projectId,
                                    task,
                                    board,
                                    canUpdateTask: canUpdateTaskProp,
                                    canDeleteTask: canDeleteTaskProp,
                                    onClose,
                                }: Props) {
    const [confirmingDelete, setConfirmingDelete] = useState(false);
    const getInitials = useInitials();

    const canUpdateTask = canUpdateTaskProp ?? board.canEdit;
    const canDeleteTask = canDeleteTaskProp ?? board.canEdit;

    const detail: UseTaskDetailReturn = useTaskDetail(task, projectId);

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
                        {canDeleteTask && !confirmingDelete && (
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

                    {confirmingDelete && canDeleteTask && (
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
                    canEdit={canUpdateTask}
                    values={detail.values}
                    errors={detail.errors}
                    processing={detail.processing}
                    setValue={detail.setValue}
                    onSubmit={() => detail.submitUpdate()}
                    submitLabel="Save changes"
                    canSubmit={detail.isDirty}
                />

                <TaskSubtasksSection
                    task={task}
                    projectId={projectId}
                    canEdit={canUpdateTask}
                />

                <TaskCommentsSection
                    task={task}
                    projectId={projectId}
                    canEdit={canUpdateTask}
                />

                <TaskTimeTrackingSection task={task} />

                <div className="border-t px-4 pt-4 pb-6">
                    <TaskActivityTimeline activities={task.activities ?? []} />
                </div>
            </SheetContent>
        </Sheet>
    );
}
