import { useState } from 'react';
import { router, useForm } from '@inertiajs/react';
import BoardColumnController from '@/actions/App/Http/Controllers/BoardColumnController';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { columnColorDotClass } from '@/lib/board-utils';
import { cn } from '@/lib/utils';
import type { BoardColumnColor, BoardColumnItem } from '@/types/board';

const COLOR_OPTIONS: Array<{ value: BoardColumnColor; label: string }> = [
    { value: 'gray', label: 'Gray' },
    { value: 'info', label: 'Blue' },
    { value: 'warning', label: 'Amber' },
    { value: 'success', label: 'Green' },
];

type Props = {
    projectId: number;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** When provided, the dialog edits this column instead of creating one. */
    column?: BoardColumnItem | null;
};

type BoardColumnFormValues = {
    name: string;
    color: BoardColumnColor;
    wip_limit: string;
    is_completed: boolean;
};

/**
 * Dialog for creating a new board column or editing an existing one
 * (name, color, WIP limit, completed status). In edit mode it also offers
 * a two-step delete that is only available while the column is empty.
 */
export function BoardColumnFormDialog({
    projectId,
    open,
    onOpenChange,
    column = null,
}: Props) {
    const isEditing = column !== null;
    const [confirmingDelete, setConfirmingDelete] = useState(false);

    const form = useForm<BoardColumnFormValues>({
        name: column?.name ?? '',
        color: column?.color ?? 'gray',
        wip_limit:
            column?.wip_limit !== null && column?.wip_limit !== undefined
                ? String(column.wip_limit)
                : '',
        is_completed: column?.is_completed ?? false,
    });

    const canDelete = column !== null && column.tasks.length === 0;

    const handleSubmit = (event: React.FormEvent<HTMLFormElement>): void => {
        event.preventDefault();

        const payload = {
            name: form.data.name.trim(),
            color: form.data.color,
            wip_limit:
                form.data.wip_limit.trim() === ''
                    ? null
                    : Number(form.data.wip_limit),
            is_completed: form.data.is_completed,
        };
        const options = {
            preserveScroll: true,
            onSuccess: () => onOpenChange(false),
        };

        form.transform(() => payload);

        if (column !== null) {
            form.patch(
                BoardColumnController.update.url({
                    project: projectId,
                    column: column.id,
                }),
                options,
            );
        } else {
            form.post(
                BoardColumnController.store.url({ project: projectId }),
                options,
            );
        }
    };

    const handleDelete = (): void => {
        if (column === null) {
            return;
        }

        router.delete(
            BoardColumnController.destroy.url({
                project: projectId,
                column: column.id,
            }),
            {
                preserveScroll: true,
                onSuccess: () => onOpenChange(false),
            },
        );
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                className="sm:max-w-md"
                data-testid="board-column-form-dialog"
            >
                <DialogHeader>
                    <DialogTitle>
                        {isEditing ? 'Edit column' : 'Create column'}
                    </DialogTitle>
                    <DialogDescription>
                        {isEditing
                            ? 'Update the name, color, and limits of this board column.'
                            : 'Add a new column to the right side of this board.'}
                    </DialogDescription>
                </DialogHeader>
                <form onSubmit={handleSubmit} className="flex flex-col gap-4">
                    <div className="grid gap-1.5">
                        <Label htmlFor="column-name">Name</Label>
                        <Input
                            id="column-name"
                            value={form.data.name}
                            onChange={(event) =>
                                form.setData((current) => ({
                                    ...current,
                                    name: event.target.value,
                                }))
                            }
                            placeholder="e.g. In Review"
                            maxLength={100}
                            required
                            data-testid="column-name"
                        />
                        {form.errors.name !== undefined && (
                            <p className="text-xs text-destructive">
                                {form.errors.name}
                            </p>
                        )}
                    </div>

                    <div className="grid gap-1.5">
                        <Label htmlFor="column-color">Color</Label>
                        <div
                            id="column-color"
                            className="flex items-center gap-2"
                        >
                            {COLOR_OPTIONS.map((option) => (
                                <Button
                                    key={option.value}
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    aria-pressed={
                                        form.data.color === option.value
                                    }
                                    className={cn(
                                        'flex-1 gap-2',
                                        form.data.color === option.value &&
                                            'border-primary ring-2 ring-primary/20',
                                    )}
                                    onClick={() =>
                                        form.setData((current) => ({
                                            ...current,
                                            color: option.value,
                                        }))
                                    }
                                    data-testid={`column-color-${option.value}`}
                                >
                                    <span
                                        className={cn(
                                            'size-2.5 shrink-0 rounded-full',
                                            columnColorDotClass[option.value],
                                        )}
                                    />
                                    {option.label}
                                </Button>
                            ))}
                        </div>
                    </div>

                    <div className="grid gap-1.5">
                        <Label htmlFor="column-wip-limit">WIP limit</Label>
                        <Input
                            id="column-wip-limit"
                            type="number"
                            min={1}
                            max={999}
                            value={form.data.wip_limit}
                            onChange={(event) =>
                                form.setData((current) => ({
                                    ...current,
                                    wip_limit: event.target.value,
                                }))
                            }
                            placeholder="Optional"
                            data-testid="column-wip-limit"
                        />
                        {form.errors.wip_limit !== undefined && (
                            <p className="text-xs text-destructive">
                                {form.errors.wip_limit}
                            </p>
                        )}
                    </div>

                    <div className="flex items-center gap-2">
                        <Checkbox
                            id="column-is-completed"
                            checked={form.data.is_completed}
                            onCheckedChange={(checked) =>
                                form.setData((current) => ({
                                    ...current,
                                    is_completed: checked === true,
                                }))
                            }
                            data-testid="column-is-completed"
                        />
                        <Label htmlFor="column-is-completed">
                            Marks tasks as completed
                        </Label>
                    </div>

                    {isEditing && (
                        <div className="grid gap-2 rounded-md border border-destructive/30 bg-destructive/5 p-3">
                            <p className="text-xs font-semibold text-destructive">
                                Delete column
                            </p>
                            {column !== null && column.tasks.length > 0 && (
                                <p className="text-xs text-muted-foreground">
                                    Move or delete the {column.tasks.length}{' '}
                                    task
                                    {column.tasks.length === 1 ? '' : 's'} in
                                    this column before deleting it.
                                </p>
                            )}
                            {confirmingDelete ? (
                                <div className="flex items-center gap-2">
                                    <Button
                                        type="button"
                                        variant="destructive"
                                        size="sm"
                                        disabled={!canDelete}
                                        onClick={handleDelete}
                                        data-testid="confirm-delete-column-button"
                                    >
                                        Yes, delete column
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            setConfirmingDelete(false)
                                        }
                                    >
                                        Cancel
                                    </Button>
                                </div>
                            ) : (
                                <Button
                                    type="button"
                                    variant="destructive"
                                    size="sm"
                                    className="w-fit"
                                    disabled={!canDelete}
                                    onClick={() => setConfirmingDelete(true)}
                                    data-testid="delete-column-button"
                                >
                                    Delete column
                                </Button>
                            )}
                        </div>
                    )}

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => onOpenChange(false)}
                            disabled={form.processing}
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            disabled={
                                form.processing || form.data.name.trim() === ''
                            }
                            data-testid="column-form-submit"
                        >
                            {form.processing
                                ? 'Saving…'
                                : isEditing
                                  ? 'Save changes'
                                  : 'Create column'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
