import type { ReactNode } from 'react';
import { ChevronDown } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { BacklogTaskRow } from '@/components/backlog/backlog-task-row';
import { cn } from '@/lib/utils';
import type { BoardColumnItem, BoardTask } from '@/types/board';
import type { SprintItem } from '@/types/sprint';

type Props = {
    title: string;
    tasks: BoardTask[];
    columns: BoardColumnItem[];
    /** Sprints a task can be moved to from the row selects. */
    sprintOptions: SprintItem[];
    canEdit: boolean;
    goal?: string | null;
    dateRange?: string | null;
    defaultOpen?: boolean;
    showStart?: boolean;
    showComplete?: boolean;
    onStart?: () => void;
    onComplete?: () => void;
    onAssignTask: (taskId: number, sprintId: number | null) => void;
    actions?: ReactNode;
};

/**
 * Collapsible section listing a sprint's (or the backlog's) tasks with
 * counts, date range, goal, and start/complete actions.
 */
export function SprintSection({
    title,
    tasks,
    columns,
    sprintOptions,
    canEdit,
    goal,
    dateRange,
    defaultOpen = true,
    showStart = false,
    showComplete = false,
    onStart,
    onComplete,
    onAssignTask,
    actions,
}: Props) {
    return (
        <Collapsible
            defaultOpen={defaultOpen}
            className="rounded-lg border bg-background"
        >
            <div className="flex items-center gap-2 p-3">
                <CollapsibleTrigger asChild>
                    <Button variant="ghost" size="sm" className="gap-1 px-1">
                        <ChevronDown
                            className={cn(
                                'size-4 transition-transform',
                                'data-[state=closed]:-rotate-90',
                            )}
                        />
                        <span className="text-sm font-semibold">{title}</span>
                    </Button>
                </CollapsibleTrigger>
                <Badge variant="secondary" className="text-xs">
                    {tasks.length} {tasks.length === 1 ? 'task' : 'tasks'}
                </Badge>
                {dateRange && (
                    <span className="text-xs text-muted-foreground">
                        {dateRange}
                    </span>
                )}
                {goal && (
                    <span className="hidden min-w-0 flex-1 truncate text-xs text-muted-foreground md:inline">
                        {goal}
                    </span>
                )}
                <div className="ml-auto flex shrink-0 items-center gap-2">
                    {actions}
                    {showStart && (
                        <Button size="sm" onClick={onStart}>
                            Start sprint
                        </Button>
                    )}
                    {showComplete && (
                        <Button
                            size="sm"
                            variant="outline"
                            onClick={onComplete}
                        >
                            Complete sprint
                        </Button>
                    )}
                </div>
            </div>
            <CollapsibleContent className="flex flex-col gap-1.5 px-3 pb-3">
                {tasks.length === 0 ? (
                    <p className="py-2 text-center text-sm text-muted-foreground">
                        No tasks yet.
                    </p>
                ) : (
                    tasks.map((task) => (
                        <BacklogTaskRow
                            key={task.id}
                            task={task}
                            columns={columns}
                            sprintOptions={sprintOptions}
                            canEdit={canEdit}
                            onAssign={onAssignTask}
                        />
                    ))
                )}
            </CollapsibleContent>
        </Collapsible>
    );
}
