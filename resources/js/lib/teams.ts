import type { WorkspaceTeam } from '@/types/teams';

/**
 * Determine whether the given team matches a client-side search query
 * across its name, member names, and project names.
 */
export function teamMatchesSearch(team: WorkspaceTeam, query: string): boolean {
    const needle = query.trim().toLowerCase();

    if (needle === '') {
        return true;
    }

    if (team.name.toLowerCase().includes(needle)) {
        return true;
    }

    const memberMatches = (team.members ?? []).some((member) =>
        member.name.toLowerCase().includes(needle),
    );

    if (memberMatches) {
        return true;
    }

    return (team.projects ?? []).some((project) =>
        project.name.toLowerCase().includes(needle),
    );
}

/**
 * Filter teams by a client-side search query.
 *
 * @param teams The teams to filter.
 * @param query The search query.
 * @return The teams matching the query.
 */
export function filterTeamsBySearch(
    teams: WorkspaceTeam[],
    query: string,
): WorkspaceTeam[] {
    return teams.filter((team) => teamMatchesSearch(team, query));
}
