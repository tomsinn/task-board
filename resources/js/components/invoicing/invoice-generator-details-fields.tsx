import { Plus } from 'lucide-react';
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
import type { GeneratorFormErrors } from '@/hooks/use-invoice-generator';
import type {
    Client,
    InvoiceGeneratorFormValues,
    InvoicingProjectOption,
} from '@/types/invoicing';

type Props = {
    values: InvoiceGeneratorFormValues;
    errors: GeneratorFormErrors;
    clients: Client[];
    projects: InvoicingProjectOption[];
    setValue: <K extends keyof InvoiceGeneratorFormValues>(
        key: K,
        value: InvoiceGeneratorFormValues[K],
    ) => void;
    onCreateClient: () => void;
};

const NO_PROJECT = 'none';

/**
 * Detail fields of the invoice generator form: client selection (with an
 * empty state that offers to create the first client), optional project,
 * issue/due dates, tax and hourly-rate overrides, and their validation
 * error messages.
 */
export function InvoiceGeneratorDetailsFields({
    values,
    errors,
    clients,
    projects,
    setValue,
    onCreateClient,
}: Props) {
    return (
        <>
            <div className="grid gap-4 sm:grid-cols-2">
                <div className="grid gap-1.5">
                    <Label htmlFor="invoice-client">Client</Label>
                    {clients.length === 0 ? (
                        <div
                            className="grid gap-2 rounded-md border border-dashed px-3 py-4 text-center"
                            data-testid="generator-no-clients"
                        >
                            <p className="text-sm text-muted-foreground">
                                No clients yet. Create one to bill this time.
                            </p>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                className="justify-self-center"
                                onClick={onCreateClient}
                                data-testid="create-first-client-button"
                            >
                                <Plus className="size-4" />
                                Create your first client
                            </Button>
                        </div>
                    ) : (
                        <Select
                            value={values.client_id}
                            onValueChange={(value) =>
                                setValue('client_id', value)
                            }
                        >
                            <SelectTrigger id="invoice-client">
                                <SelectValue placeholder="Select a client" />
                            </SelectTrigger>
                            <SelectContent>
                                {clients.map((client) => (
                                    <SelectItem
                                        key={client.id}
                                        value={String(client.id)}
                                    >
                                        {client.company_name ?? client.name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    )}
                    {errors.client_id !== undefined && (
                        <p className="text-xs text-destructive">
                            {errors.client_id}
                        </p>
                    )}
                    {errors.team_id !== undefined && (
                        <p
                            className="text-xs text-destructive"
                            data-testid="generator-team-id-error"
                        >
                            {errors.team_id}
                        </p>
                    )}
                </div>

                <div className="grid gap-1.5">
                    <Label htmlFor="invoice-project">Project</Label>
                    <Select
                        value={
                            values.project_id === ''
                                ? NO_PROJECT
                                : values.project_id
                        }
                        onValueChange={(value) =>
                            setValue(
                                'project_id',
                                value === NO_PROJECT ? '' : value,
                            )
                        }
                    >
                        <SelectTrigger id="invoice-project">
                            <SelectValue placeholder="Select a project" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={NO_PROJECT}>
                                No project
                            </SelectItem>
                            {projects.map((project) => (
                                <SelectItem
                                    key={project.id}
                                    value={String(project.id)}
                                >
                                    {project.key} — {project.name}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>
            </div>

            <div className="grid gap-4 sm:grid-cols-2">
                <div className="grid gap-1.5">
                    <Label htmlFor="invoice-issue-date">Issue date</Label>
                    <Input
                        id="invoice-issue-date"
                        type="date"
                        value={values.issue_date}
                        onChange={(event) =>
                            setValue('issue_date', event.target.value)
                        }
                    />
                    {errors.issue_date !== undefined && (
                        <p className="text-xs text-destructive">
                            {errors.issue_date}
                        </p>
                    )}
                </div>
                <div className="grid gap-1.5">
                    <Label htmlFor="invoice-due-date">Due date</Label>
                    <Input
                        id="invoice-due-date"
                        type="date"
                        value={values.due_date}
                        onChange={(event) =>
                            setValue('due_date', event.target.value)
                        }
                    />
                    {errors.due_date !== undefined && (
                        <p className="text-xs text-destructive">
                            {errors.due_date}
                        </p>
                    )}
                </div>
            </div>

            <div className="grid gap-4 sm:grid-cols-2">
                <div className="grid gap-1.5">
                    <Label htmlFor="invoice-tax">Tax rate (%)</Label>
                    <Input
                        id="invoice-tax"
                        inputMode="decimal"
                        value={values.tax_percent}
                        onChange={(event) =>
                            setValue('tax_percent', event.target.value)
                        }
                        placeholder="0"
                    />
                    {errors.tax_percent !== undefined && (
                        <p className="text-xs text-destructive">
                            {errors.tax_percent}
                        </p>
                    )}
                </div>
                <div className="grid gap-1.5">
                    <Label htmlFor="invoice-rate">
                        Hourly rate override ($)
                    </Label>
                    <Input
                        id="invoice-rate"
                        inputMode="decimal"
                        value={values.rate_dollars}
                        onChange={(event) =>
                            setValue('rate_dollars', event.target.value)
                        }
                        placeholder="Project/client default"
                    />
                    {errors.rate_dollars !== undefined && (
                        <p className="text-xs text-destructive">
                            {errors.rate_dollars}
                        </p>
                    )}
                </div>
            </div>
        </>
    );
}
