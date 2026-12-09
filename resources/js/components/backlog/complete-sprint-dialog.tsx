import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useBacklog } from '@/hooks/use-backlog';
import { countSprintTasks } from '@/lib/sprint-utils';
import type { BoardColumnItem } from '@/types/board';
import type { SprintItem } from '@/types/sprint';

/** Sentinel value for rolling unfinished tasks into the backlog. */
const BACKLOG_TARGET = 'none';

type Props = {
    projectId: number;
    sprint: SprintItem;
    columns: BoardColumnItem[];
    planningSprints: SprintItem[];
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/**
 * Dialog for completing an active sprint: shows completed vs. incomplete
 * task counts and rolls unfinished tasks into the backlog or a planning
 * sprint.
 */
export function CompleteSprintDialog({
    projectId,
    sprint,
    columns,
    planningSprints,
    open,
    onOpenChange,
}: Props) {
    const backlog = useBacklog(projectId);
    const [targetSprintId, setTargetSprintId] =
        useState<string>(BACKLOG_TARGET);
    const counts = countSprintTasks(sprint.tasks, columns);

    const handleComplete = (): void => {
        backlog.completeSprint(
            sprint.id,
            targetSprintId === BACKLOG_TARGET ? null : Number(targetSprintId),
        );
        onOpenChange(false);
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                className="sm:max-w-md"
                data-testid="complete-sprint-dialog"
            >
                <DialogHeader>
                    <DialogTitle>Complete “{sprint.name}”</DialogTitle>
                    <DialogDescription>
                        Finish this sprint and choose where its unfinished tasks
                        should go.
                    </DialogDescription>
                </DialogHeader>

                <div
                    className="flex gap-3"
                    data-testid="complete-sprint-counts"
                >
                    <div className="flex-1 rounded-md border p-3 text-center">
                        <p className="text-2xl font-semibold text-emerald-600">
                            {counts.completed}
                        </p>
                        <p className="text-xs text-muted-foreground">
                            completed
                        </p>
                    </div>
                    <div className="flex-1 rounded-md border p-3 text-center">
                        <p className="text-2xl font-semibold text-amber-600">
                            {counts.incomplete}
                        </p>
                        <p className="text-xs text-muted-foreground">
                            incomplete
                        </p>
                    </div>
                </div>

                <div className="flex flex-col gap-1.5">
                    <Label>Roll unfinished tasks into</Label>
                    <Select
                        value={targetSprintId}
                        onValueChange={setTargetSprintId}
                    >
                        <SelectTrigger data-testid="complete-sprint-target">
                            <SelectValue placeholder="Choose a destination" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={BACKLOG_TARGET}>
                                Backlog
                            </SelectItem>
                            {planningSprints.map((planned) => (
                                <SelectItem
                                    key={planned.id}
                                    value={String(planned.id)}
                                >
                                    <span className="truncate">
                                        {planned.name}
                                    </span>
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>

                <DialogFooter>
                    <Button
                        variant="outline"
                        onClick={() => onOpenChange(false)}
                    >
                        Cancel
                    </Button>
                    <Button
                        onClick={handleComplete}
                        data-testid="complete-sprint-submit"
                    >
                        Complete sprint
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
