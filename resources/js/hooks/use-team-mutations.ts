import { router } from '@inertiajs/react';
import { useCallback } from 'react';
import teamsRoutes from '@/routes/teams';
import type { WorkspaceTeam } from '@/types/teams';

export type UseTeamMutationsOptions = {
    onMutated?: () => void;
};

/**
 * Inertia mutations for workspace team management: creating, updating
 * (name + member checklist), and deleting teams via the Wayfinder route
 * actions. All mutations preserve scroll position so the teams grid stays
 * in place.
 */
export function useTeamMutations({ onMutated }: UseTeamMutationsOptions = {}) {
    const createTeam = useCallback(
        (name: string, memberIds: number[]): void => {
            router.post(
                teamsRoutes.store().url,
                { name, member_ids: memberIds },
                { preserveScroll: true, onSuccess: () => onMutated?.() },
            );
        },
        [onMutated],
    );

    const updateTeam = useCallback(
        (team: WorkspaceTeam, name: string, memberIds: number[]): void => {
            router.put(
                teamsRoutes.update.url({ team: team.id }),
                { name, member_ids: memberIds },
                { preserveScroll: true, onSuccess: () => onMutated?.() },
            );
        },
        [onMutated],
    );

    const deleteTeam = useCallback((team: WorkspaceTeam): void => {
        router.delete(teamsRoutes.destroy.url({ team: team.id }), {
            preserveScroll: true,
        });
    }, []);

    return { createTeam, updateTeam, deleteTeam };
}
