import { Head, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { Plus } from 'lucide-react';
import { ClientFormDialog } from '@/components/invoicing/client-form-dialog';
import { ClientsPanel } from '@/components/invoicing/clients-panel';
import { Button } from '@/components/ui/button';
import { usePermission } from '@/hooks/use-permission';
import clientsRoutes from '@/routes/clients';
import type { PageProps } from '@/types';
import type { Client, ClientsIndexProps } from '@/types/invoicing';

export default function Clients() {
    const { clients } = usePage<ClientsIndexProps>().props;
    const { teams } = usePage<PageProps>().props;
    const { can } = usePermission();
    const [dialogOpen, setDialogOpen] = useState(false);
    const [editingClient, setEditingClient] = useState<Client | null>(null);

    const openEditDialog = (client: Client): void => {
        setEditingClient(client);
        setDialogOpen(true);
    };

    const closeDialog = (open: boolean): void => {
        setDialogOpen(open);

        if (!open) {
            setEditingClient(null);
        }
    };

    return (
        <>
            <Head title="Clients" />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-semibold">Clients</h1>
                        <p className="text-sm text-muted-foreground">
                            Manage the clients you bill.
                        </p>
                    </div>
                    {can('clients.create') && (
                        <Button
                            onClick={() => closeDialog(true)}
                            data-testid="new-client-button"
                        >
                            <Plus className="size-4" />
                            New client
                        </Button>
                    )}
                </div>

                <ClientsPanel clients={clients} onEdit={openEditDialog} />

                <ClientFormDialog
                    open={dialogOpen}
                    onOpenChange={closeDialog}
                    teams={teams ?? []}
                    client={editingClient}
                />
            </div>
        </>
    );
}

Clients.layout = {
    breadcrumbs: [
        {
            title: 'Clients',
            href: clientsRoutes.index(),
        },
    ],
};
