import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { taskPriorityBadge, taskTypeBadge } from '@/lib/board-utils';
import { NONE_VALUE, UNASSIGNED_VALUE } from '@/lib/task-form';
import type {
    BoardColumnItem,
    BoardEpic,
    BoardMember,
    TaskFormValues,
    TaskPriority,
    TaskType,
} from '@/types/board';

type Props = {
    columns: BoardColumnItem[];
    epics: BoardEpic[];
    members: BoardMember[];
    canEdit: boolean;
    values: TaskFormValues;
    errors: Partial<Record<keyof TaskFormValues, string>>;
    processing: boolean;
    setValue: <K extends keyof TaskFormValues>(
        key: K,
        value: TaskFormValues[K],
    ) => void;
    onSubmit: () => void;
    submitLabel: string;
    canSubmit: boolean;
};

const TASK_TYPES: TaskType[] = ['story', 'task', 'bug', 'subtask'];
const TASK_PRIORITIES: TaskPriority[] = ['low', 'medium', 'high'];

/**
 * Editable task fields shared by the detail drawer and the quick-create
 * sheet. All state and mutations come from the caller; this component only
 * renders inputs.
 */
export function TaskDetailForm({
    columns,
    epics,
    members,
    canEdit,
    values,
    errors,
    processing,
    setValue,
    onSubmit,
    submitLabel,
    canSubmit,
}: Props) {
    return (
        <form
            className="flex flex-col gap-4 p-4"
            onSubmit={(event) => {
                event.preventDefault();
                onSubmit();
            }}
            data-testid="task-detail-form"
        >
            <div className="grid gap-1.5">
                <Label htmlFor="task-title">Title</Label>
                <Input
                    id="task-title"
                    value={values.title}
                    disabled={!canEdit}
                    onChange={(event) => setValue('title', event.target.value)}
                />
                <InputError message={errors.title} />
            </div>

            <div className="grid gap-1.5">
                <Label htmlFor="task-description">Description</Label>
                <textarea
                    id="task-description"
                    rows={4}
                    className="flex min-h-16 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs transition-colors outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50"
                    value={values.description}
                    disabled={!canEdit}
                    onChange={(event) =>
                        setValue('description', event.target.value)
                    }
                />
                <InputError message={errors.description} />
            </div>

            <div className="grid grid-cols-2 gap-3">
                <div className="grid gap-1.5">
                    <Label>Type</Label>
                    <Select
                        value={values.type}
                        disabled={!canEdit}
                        onValueChange={(value) =>
                            setValue('type', value as TaskType)
                        }
                    >
                        <SelectTrigger className="w-full">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {TASK_TYPES.map((type) => (
                                <SelectItem key={type} value={type}>
                                    {taskTypeBadge(type).label}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <InputError message={errors.type} />
                </div>

                <div className="grid gap-1.5">
                    <Label>Priority</Label>
                    <Select
                        value={values.priority}
                        disabled={!canEdit}
                        onValueChange={(value) =>
                            setValue('priority', value as TaskPriority)
                        }
                    >
                        <SelectTrigger className="w-full">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {TASK_PRIORITIES.map((priority) => (
                                <SelectItem key={priority} value={priority}>
                                    {taskPriorityBadge(priority).label}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <InputError message={errors.priority} />
                </div>
            </div>
            <div className="grid gap-1.5">
                <Label>Column</Label>
                <Select
                    value={values.board_column_id}
                    disabled={!canEdit}
                    onValueChange={(value) =>
                        setValue('board_column_id', value)
                    }
                >
                    <SelectTrigger className="w-full">
                        <SelectValue placeholder="Select a column" />
                    </SelectTrigger>
                    <SelectContent>
                        {columns.map((column) => (
                            <SelectItem
                                key={column.id}
                                value={String(column.id)}
                            >
                                {column.name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                <InputError message={errors.board_column_id} />
            </div>

            <div className="grid grid-cols-2 gap-3">
                <div className="grid gap-1.5">
                    <Label>Assignee</Label>
                    <Select
                        value={values.assignee_id}
                        disabled={!canEdit}
                        onValueChange={(value) =>
                            setValue('assignee_id', value)
                        }
                    >
                        <SelectTrigger className="w-full">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={UNASSIGNED_VALUE}>
                                Unassigned
                            </SelectItem>
                            {members.map((member) => (
                                <SelectItem
                                    key={member.id}
                                    value={String(member.id)}
                                >
                                    {member.name}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <InputError message={errors.assignee_id} />
                </div>

                <div className="grid gap-1.5">
                    <Label>Epic</Label>
                    <Select
                        value={values.epic_id}
                        disabled={!canEdit}
                        onValueChange={(value) => setValue('epic_id', value)}
                    >
                        <SelectTrigger className="w-full">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={NONE_VALUE}>None</SelectItem>
                            {epics.map((epic) => (
                                <SelectItem
                                    key={epic.id}
                                    value={String(epic.id)}
                                >
                                    {epic.name}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <InputError message={errors.epic_id} />
                </div>
            </div>

            <div className="grid gap-1.5">
                <Label htmlFor="task-due-date">Due date</Label>
                <Input
                    id="task-due-date"
                    type="date"
                    value={values.due_date}
                    disabled={!canEdit}
                    onChange={(event) =>
                        setValue('due_date', event.target.value)
                    }
                />
                <InputError message={errors.due_date} />
            </div>

            {canEdit && (
                <Button
                    type="submit"
                    disabled={!canSubmit || processing}
                    data-testid="task-detail-save"
                >
                    {processing ? 'Saving…' : submitLabel}
                </Button>
            )}
        </form>
    );
}
