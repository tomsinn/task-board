import { Pencil, Users } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { usePermission } from '@/hooks/use-permission';
import { formatCents } from '@/lib/invoicing';
import type { Client } from '@/types/invoicing';

type Props = {
    clients: Client[];
    onEdit?: (client: Client) => void;
};

/**
 * Directory card listing the team's clients with their default hourly
 * rate. Rows are clickable when an `onEdit` handler is provided and the
 * user may update clients.
 */
export function ClientsPanel({ clients, onEdit }: Props) {
    const { can } = usePermission();
    const canEditClients = onEdit !== undefined && can('clients.update');

    return (
        <Card className="gap-0 divide-y py-0" data-testid="clients-panel">
            <div className="flex items-center gap-2 px-5 py-3">
                <Users className="size-4 text-muted-foreground" />
                <h2 className="text-sm font-semibold">Clients</h2>
                <span className="text-xs text-muted-foreground">
                    {clients.length}
                </span>
            </div>

            {clients.length === 0 ? (
                <CardContent className="px-5 py-6 text-center text-sm text-muted-foreground">
                    No clients yet. Create one before generating invoices.
                </CardContent>
            ) : (
                clients.map((client) => (
                    <div
                        key={client.id}
                        className="flex items-center justify-between gap-3 px-5 py-3"
                        data-testid={`client-row-${client.id}`}
                    >
                        <div className="grid min-w-0 gap-0.5">
                            <span className="truncate text-sm font-medium">
                                {client.name}
                            </span>
                            <span className="truncate text-xs text-muted-foreground">
                                {client.company_name !== null
                                    ? `${client.company_name} · `
                                    : ''}
                                {client.email ?? 'No email'}
                            </span>
                        </div>

                        <div className="flex items-center gap-3">
                            <span className="text-sm tabular-nums">
                                {formatCents(
                                    client.default_hourly_rate_cents,
                                    client.currency,
                                )}
                                <span className="text-xs text-muted-foreground">
                                    /hr
                                </span>
                            </span>
                            {canEditClients && onEdit !== undefined && (
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    className="size-8"
                                    onClick={() => onEdit(client)}
                                    aria-label={`Edit ${client.name}`}
                                >
                                    <Pencil className="size-3.5" />
                                </Button>
                            )}
                        </div>
                    </div>
                ))
            )}
        </Card>
    );
}
