import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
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
import { useClientForm } from '@/hooks/use-client-form';
import type { SharedTeam } from '@/types/auth';
import type { Client } from '@/types/invoicing';

type Props = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    teams: SharedTeam[];
    client?: Client | null;
};

/**
 * Dialog for creating a new client or editing an existing one. The default
 * hourly rate is typed in dollars and converted to integer cents.
 */
export function ClientFormDialog({
    open,
    onOpenChange,
    teams,
    client = null,
}: Props) {
    const { values, errors, processing, setValue, submit } = useClientForm({
        teams,
        client,
        open,
        onSubmitted: () => onOpenChange(false),
    });

    const handleSubmit = (event: React.FormEvent<HTMLFormElement>): void => {
        event.preventDefault();
        submit();
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>
                        {client !== null ? 'Edit client' : 'New client'}
                    </DialogTitle>
                    <DialogDescription>
                        {client !== null
                            ? 'Update this client’s billing details.'
                            : 'Add a client to bill their projects and time.'}
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={handleSubmit} className="grid gap-4">
                    <div className="grid gap-1.5">
                        <Label htmlFor="client-team">Team</Label>
                        <Select
                            value={values.team_id}
                            onValueChange={(value) =>
                                setValue('team_id', value)
                            }
                        >
                            <SelectTrigger id="client-team">
                                <SelectValue placeholder="Select a team" />
                            </SelectTrigger>
                            <SelectContent>
                                {teams.map((team) => (
                                    <SelectItem
                                        key={team.id}
                                        value={String(team.id)}
                                    >
                                        {team.name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        {errors.team_id !== undefined && (
                            <p className="text-xs text-destructive">
                                {errors.team_id}
                            </p>
                        )}
                    </div>

                    <div className="grid gap-1.5">
                        <Label htmlFor="client-name">Name</Label>
                        <Input
                            id="client-name"
                            value={values.name}
                            onChange={(event) =>
                                setValue('name', event.target.value)
                            }
                            placeholder="Client or contact name"
                            maxLength={255}
                        />
                        {errors.name !== undefined && (
                            <p className="text-xs text-destructive">
                                {errors.name}
                            </p>
                        )}
                    </div>

                    <div className="grid gap-1.5 sm:grid-cols-2">
                        <div className="grid gap-1.5">
                            <Label htmlFor="client-company">Company</Label>
                            <Input
                                id="client-company"
                                value={values.company_name}
                                onChange={(event) =>
                                    setValue('company_name', event.target.value)
                                }
                                placeholder="Optional"
                                maxLength={255}
                            />
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="client-email">Email</Label>
                            <Input
                                id="client-email"
                                type="email"
                                value={values.email}
                                onChange={(event) =>
                                    setValue('email', event.target.value)
                                }
                                placeholder="Optional"
                                maxLength={255}
                            />
                            {errors.email !== undefined && (
                                <p className="text-xs text-destructive">
                                    {errors.email}
                                </p>
                            )}
                        </div>
                    </div>

                    <div className="grid gap-1.5">
                        <Label htmlFor="client-address">Address</Label>
                        <Input
                            id="client-address"
                            value={values.address}
                            onChange={(event) =>
                                setValue('address', event.target.value)
                            }
                            placeholder="Optional"
                        />
                    </div>

                    <div className="grid gap-1.5 sm:grid-cols-2">
                        <div className="grid gap-1.5">
                            <Label htmlFor="client-rate">
                                Default hourly rate
                            </Label>
                            <Input
                                id="client-rate"
                                inputMode="decimal"
                                value={values.rate_dollars}
                                onChange={(event) =>
                                    setValue('rate_dollars', event.target.value)
                                }
                                placeholder="100.00"
                            />
                            {errors.rate_dollars !== undefined && (
                                <p className="text-xs text-destructive">
                                    {errors.rate_dollars}
                                </p>
                            )}
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="client-currency">Currency</Label>
                            <Input
                                id="client-currency"
                                value={values.currency}
                                onChange={(event) =>
                                    setValue('currency', event.target.value)
                                }
                                maxLength={3}
                                placeholder="USD"
                            />
                        </div>
                    </div>

                    <div className="grid gap-1.5">
                        <Label htmlFor="client-notes">Notes</Label>
                        <Input
                            id="client-notes"
                            value={values.notes}
                            onChange={(event) =>
                                setValue('notes', event.target.value)
                            }
                            placeholder="Optional"
                        />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => onOpenChange(false)}
                            disabled={processing}
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            disabled={processing}
                            data-testid="client-submit"
                        >
                            {processing
                                ? 'Saving…'
                                : client !== null
                                  ? 'Save changes'
                                  : 'Create client'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
