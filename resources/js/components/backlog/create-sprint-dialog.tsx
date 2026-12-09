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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useBacklog } from '@/hooks/use-backlog';

type Props = {
    projectId: number;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

type CreateSprintFormValues = {
    name: string;
    goal: string;
    starts_at: string;
    ends_at: string;
};

const EMPTY_FORM: CreateSprintFormValues = {
    name: '',
    goal: '',
    starts_at: '',
    ends_at: '',
};

/**
 * Dialog form for creating a planning sprint in the current project.
 */
export function CreateSprintDialog({ projectId, open, onOpenChange }: Props) {
    const backlog = useBacklog(projectId);
    const [values, setValues] = useState<CreateSprintFormValues>(EMPTY_FORM);

    const update = (patch: Partial<CreateSprintFormValues>): void => {
        setValues((current) => ({ ...current, ...patch }));
    };

    const handleSubmit = (event: React.FormEvent<HTMLFormElement>): void => {
        event.preventDefault();

        backlog.createSprint(values, () => {
            setValues(EMPTY_FORM);
            onOpenChange(false);
        });
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                className="sm:max-w-md"
                data-testid="create-sprint-dialog"
            >
                <DialogHeader>
                    <DialogTitle>Create sprint</DialogTitle>
                    <DialogDescription>
                        Plan a new sprint. It starts in the planning state and
                        can be started once tasks are assigned.
                    </DialogDescription>
                </DialogHeader>
                <form onSubmit={handleSubmit} className="flex flex-col gap-4">
                    <div className="flex flex-col gap-1.5">
                        <Label htmlFor="sprint-name">Name</Label>
                        <Input
                            id="sprint-name"
                            value={values.name}
                            onChange={(event) =>
                                update({ name: event.target.value })
                            }
                            placeholder="Sprint 1"
                            required
                            maxLength={255}
                            data-testid="create-sprint-name"
                        />
                    </div>
                    <div className="flex flex-col gap-1.5">
                        <Label htmlFor="sprint-goal">Goal</Label>
                        <Input
                            id="sprint-goal"
                            value={values.goal}
                            onChange={(event) =>
                                update({ goal: event.target.value })
                            }
                            placeholder="What should this sprint achieve?"
                            data-testid="create-sprint-goal"
                        />
                    </div>
                    <div className="grid grid-cols-2 gap-3">
                        <div className="flex flex-col gap-1.5">
                            <Label htmlFor="sprint-starts-at">Starts</Label>
                            <Input
                                id="sprint-starts-at"
                                type="date"
                                value={values.starts_at}
                                onChange={(event) =>
                                    update({ starts_at: event.target.value })
                                }
                                data-testid="create-sprint-starts-at"
                            />
                        </div>
                        <div className="flex flex-col gap-1.5">
                            <Label htmlFor="sprint-ends-at">Ends</Label>
                            <Input
                                id="sprint-ends-at"
                                type="date"
                                value={values.ends_at}
                                onChange={(event) =>
                                    update({ ends_at: event.target.value })
                                }
                                data-testid="create-sprint-ends-at"
                            />
                        </div>
                    </div>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => onOpenChange(false)}
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            disabled={values.name.trim() === ''}
                            data-testid="create-sprint-submit"
                        >
                            Create sprint
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
