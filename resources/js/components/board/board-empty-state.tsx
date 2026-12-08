import { Link } from '@inertiajs/react';
import { FolderKanban } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { usePermission } from '@/hooks/use-permission';
import { dashboard } from '@/routes';

export function BoardEmptyState() {
    const { hasAnyRole } = usePermission();
    const canManageProjects = hasAnyRole(['admin', 'super-admin']);

    return (
        <div className="flex flex-1 items-center justify-center p-8">
            <div className="max-w-md text-center">
                <div className="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-muted">
                    <FolderKanban className="h-7 w-7 text-muted-foreground" />
                </div>
                <h2 className="font-medium">No projects assigned yet</h2>
                <p className="mt-1 text-sm text-muted-foreground">
                    A team admin needs to assign you to a team or project before
                    your Kanban board shows up here.
                </p>
                <div className="mt-4 flex justify-center">
                    {canManageProjects ? (
                        <Button asChild>
                            <Link href="/admin">Go to admin panel</Link>
                        </Button>
                    ) : (
                        <Button asChild variant="outline">
                            <Link href={dashboard()}>Back to dashboard</Link>
                        </Button>
                    )}
                </div>
            </div>
        </div>
    );
}
