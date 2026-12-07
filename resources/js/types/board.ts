import type { User } from './auth';

export type TaskType = 'story' | 'task' | 'bug' | 'subtask';

export type TaskPriority = 'low' | 'medium' | 'high';

export type BoardColumnColor = 'gray' | 'info' | 'warning' | 'success';

export type BoardProjectSummary = {
    id: number;
    name: string;
    key: string;
};

export type BoardEpic = {
    id: number;
    name: string;
};

export type BoardTeam = {
    id: number;
    name: string;
};

export type BoardAssignee = Pick<User, 'id' | 'name'> & {
    avatar?: string | null;
};

export type BoardTask = {
    id: number;
    key: string;
    title: string;
    description: string | null;
    type: TaskType;
    priority: TaskPriority;
    due_date: string | null;
    position: number;
    board_column_id: number | null;
    epic: BoardEpic | null;
    team: BoardTeam | null;
    assignee: BoardAssignee | null;
};

export type BoardColumnItem = {
    id: number;
    name: string;
    color: BoardColumnColor;
    position: number;
    wip_limit: number | null;
    is_completed: boolean;
    tasks: BoardTask[];
};

export type BoardProject = BoardProjectSummary & {
    board_columns: BoardColumnItem[];
};

export type BoardPageProps = {
    projects: BoardProjectSummary[];
    currentProject: BoardProject;
    canEdit: boolean;
};