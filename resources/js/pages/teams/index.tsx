import { Head, usePage } from '@inertiajs/react';
import { Plus, Search, Users } from 'lucide-react';
import { useState } from 'react';
import { TeamCard } from '@/components/teams/team-card';
import { TeamFormDialog } from '@/components/teams/team-form-dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useTeamMutations } from '@/hooks/use-team-mutations';
import { filterTeamsBySearch } from '@/lib/teams';
import teamsRoutes from '@/routes/teams';
import type { TeamsPageProps, WorkspaceTeam } from '@/types/teams';

type DialogTarget = {
    open: boolean;
    team: WorkspaceTeam | null;
};

const CLOSED_DIALOG: DialogTarget = { open: false, team: null };

export default function Teams() {
    const { teams, availableUsers, can } = usePage<TeamsPageProps>().props;
    const [search, setSearch] = useState('');
    const [dialog, setDialog] = useState<DialogTarget>(CLOSED_DIALOG);

    const { createTeam, updateTeam, deleteTeam } = useTeamMutations({
        onMutated: () => setDialog(CLOSED_DIALOG),
    });

    const visibleTeams = filterTeamsBySearch(teams, search);

    const handleSubmit = (name: string, memberIds: number[]): void => {
        if (dialog.team !== null) {
            updateTeam(dialog.team, name, memberIds);

            return;
        }

        createTeam(name, memberIds);
    };

    return (
        <>
            <Head title="Teams" />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-semibold">Teams</h1>
                        <p className="text-sm text-muted-foreground">
                            Manage workspace teams, their members, and assigned
                            projects.
                        </p>
                    </div>
                    <div className="flex items-center gap-3">
                        <div className="relative w-64">
                            <Search
                                className="absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <Input
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Search teams, members, projects…"
                                className="pl-8"
                                data-testid="teams-search"
                            />
                        </div>
                        {can.create && (
                            <Button
                                onClick={() =>
                                    setDialog({ open: true, team: null })
                                }
                                data-testid="new-team-button"
                            >
                                <Plus className="size-4" />
                                New Team
                            </Button>
                        )}
                    </div>
                </div>

                {visibleTeams.length === 0 ? (
                    <div
                        className="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed bg-card p-8 text-center"
                        data-testid="teams-empty-state"
                    >
                        <Users
                            className="size-8 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <p className="text-sm text-muted-foreground">
                            {search.trim() !== ''
                                ? 'No teams match your search.'
                                : 'No teams yet. Create the first team to get started.'}
                        </p>
                    </div>
                ) : (
                    <div className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                        {visibleTeams.map((team) => (
                            <TeamCard
                                key={team.id}
                                team={team}
                                onEdit={(target) =>
                                    setDialog({ open: true, team: target })
                                }
                                onDelete={deleteTeam}
                            />
                        ))}
                    </div>
                )}
            </div>

            <TeamFormDialog
                open={dialog.open}
                onOpenChange={(open) =>
                    setDialog((current) => ({ ...current, open }))
                }
                availableUsers={availableUsers}
                team={dialog.team}
                onSubmit={handleSubmit}
            />
        </>
    );
}

Teams.layout = {
    breadcrumbs: [
        {
            title: 'Teams',
            href: teamsRoutes.index(),
        },
    ],
};
