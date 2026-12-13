import type {
    BoardColumnItem,
    BoardEpic,
    BoardMember,
    BoardProjectSummary,
    BoardTask,
} from './board';

export type SprintStatus = 'planning' | 'active' | 'completed';

/**
 * Sprint metadata without its tasks. Serialized by the board view as
 * `currentProject.active_sprint`.
 */
export type ActiveSprintSummary = {
    id: number;
    name: string;
    goal: string | null;
    status: SprintStatus;
    starts_at: string | null;
    ends_at: string | null;
};

/**
 * Sprint serialized for the backlog page, including its tasks.
 */
export type SprintItem = ActiveSprintSummary & {
    tasks: BoardTask[];
};

export type BacklogPermissions = {
    createSprint: boolean;
    manageSprints: boolean;
};

export type BacklogPageProps = {
    projects: BoardProjectSummary[];
    currentProject: BoardProjectSummary;
    activeSprint: SprintItem | null;
    planningSprints: SprintItem[];
    backlogTasks: BoardTask[];
    columns: BoardColumnItem[];
    epics: BoardEpic[];
    members: BoardMember[];
    canEdit: boolean;
    can: BacklogPermissions;
};
