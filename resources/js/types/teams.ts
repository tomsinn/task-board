import type { PageProps } from '@/types';

/**
 * A member of a workspace team, serialized by TeamResource.
 */
export type TeamMember = {
    id: number;
    name: string;
    email: string;
};

/**
 * The project summary embedded in a team payload.
 */
export type TeamProjectSummary = {
    id: number;
    name: string;
};

/**
 * A workspace team, serialized by TeamResource. The `members` and
 * `projects` relations are only present when eager-loaded by the server.
 */
export type WorkspaceTeam = {
    id: number;
    name: string;
    users_count: number;
    projects_count: number;
    created_at: string;
    members?: TeamMember[];
    projects?: TeamProjectSummary[];
    can: {
        update: boolean;
        delete: boolean;
    };
};

/**
 * Props for the teams management page, mirroring BuildTeamsPropsAction.
 */
export type TeamsPageProps = PageProps & {
    teams: WorkspaceTeam[];
    availableUsers: TeamMember[];
    can: {
        create: boolean;
    };
};
