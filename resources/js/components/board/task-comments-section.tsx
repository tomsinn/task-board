import { usePage } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import InputError from '@/components/input-error';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { formatCommentTimestamp } from '@/lib/board-utils';
import { useInitials } from '@/hooks/use-initials';
import { usePermission } from '@/hooks/use-permission';
import { useTaskComments } from '@/hooks/use-task-comments';
import type { PageProps } from '@/types';
import type { BoardTask } from '@/types/board';

type Props = {
    task: BoardTask;
    projectId: number;
    canEdit: boolean;
};

/**
 * Comment thread for a board task: list of existing comments with author
 * info and delete actions, plus a composer for board editors. Delete is
 * available to the comment author and administrators (mirrors the backend
 * check in BoardController::destroyComment).
 */
export function TaskCommentsSection({ task, projectId, canEdit }: Props) {
    const comments = useTaskComments(task, projectId);
    const getInitials = useInitials();
    const { hasAnyRole } = usePermission();
    const currentUserId = usePage<PageProps>().props.auth?.user?.id ?? null;
    const isAdmin = hasAnyRole(['admin', 'super-admin']);

    return (
        <section
            className="flex flex-col gap-3 border-t p-4"
            data-testid="task-comments-section"
        >
            <h3 className="text-sm font-medium">
                Comments ({task.comments.length})
            </h3>

            {task.comments.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    No comments yet.
                </p>
            ) : (
                <ul className="flex flex-col gap-3">
                    {task.comments.map((comment) => {
                        const canDeleteComment =
                            canEdit &&
                            (comment.author.id === currentUserId || isAdmin);

                        return (
                            <li
                                key={comment.id}
                                className="flex items-start gap-2.5"
                                data-testid={`task-comment-${comment.id}`}
                            >
                                <Avatar className="size-7 shrink-0">
                                    <AvatarFallback className="text-[10px]">
                                        {getInitials(comment.author.name)}
                                    </AvatarFallback>
                                </Avatar>
                                <div className="min-w-0 flex-1">
                                    <div className="flex items-center gap-2">
                                        <span className="truncate text-sm font-medium">
                                            {comment.author.name}
                                        </span>
                                        <span className="shrink-0 text-xs text-muted-foreground">
                                            {formatCommentTimestamp(
                                                comment.created_at,
                                            )}
                                        </span>
                                    </div>
                                    <p className="text-sm whitespace-pre-wrap">
                                        {comment.body}
                                    </p>
                                </div>
                                {canDeleteComment && (
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        className="size-7 shrink-0"
                                        aria-label="Delete comment"
                                        disabled={
                                            comments.deletingId === comment.id
                                        }
                                        data-testid={`task-comment-delete-${comment.id}`}
                                        onClick={() =>
                                            comments.deleteComment(comment.id)
                                        }
                                    >
                                        <Trash2 className="size-3.5 text-destructive" />
                                    </Button>
                                )}
                            </li>
                        );
                    })}
                </ul>
            )}

            {canEdit && (
                <form
                    className="flex flex-col gap-2"
                    onSubmit={(event) => {
                        event.preventDefault();
                        comments.submitComment();
                    }}
                >
                    <Label htmlFor="task-comment-body" className="sr-only">
                        Add a comment
                    </Label>
                    <textarea
                        id="task-comment-body"
                        rows={3}
                        placeholder="Leave a comment…"
                        className="flex min-h-16 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs transition-colors outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50"
                        value={comments.body}
                        disabled={comments.processing}
                        data-testid="task-comment-body"
                        onChange={(event) =>
                            comments.setBody(event.target.value)
                        }
                    />
                    <InputError message={comments.errors.body} />
                    <Button
                        type="submit"
                        size="sm"
                        className="self-end"
                        disabled={
                            comments.processing || comments.body.trim() === ''
                        }
                        data-testid="task-comment-submit"
                    >
                        {comments.processing ? 'Posting…' : 'Comment'}
                    </Button>
                </form>
            )}
        </section>
    );
}
