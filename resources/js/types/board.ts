import type { User } from './auth';
import type { ActiveSprintSummary } from './sprint';
import type { TimeEntry } from './time-tracking';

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

export type BoardMember = {
    id: number;
    name: string;
};

export type BoardTaskComment = {
    id: number;
    body: string;
    created_at: string | null;
    author: BoardMember;
};

export type BoardTaskSubtask = {
    id: number;
    title: string;
    is_completed: boolean;
    position: number;
};

/**
 * A single tracked field change stored on a task activity entry. Values are
 * pre-resolved human-readable labels (or null) so history stays readable
 * even if related records are deleted later.
 */
export type TaskActivityChange = {
    field: string;
    from: string | null;
    to: string | null;
};

export type BoardTaskActivity = {
    id: number;
    action: 'created' | 'updated' | 'column_moved';
    changes: TaskActivityChange[] | null;
    created_at: string | null;
    actor: BoardMember | null;
};

export type BoardTask = {
    id: number;
    project_id: number;
    key: string;
    title: string;
    description: string | null;
    type: TaskType;
    priority: TaskPriority;
    due_date: string | null;
    position: number;
    board_column_id: number | null;
    sprint_id: number | null;
    epic_id: number | null;
    assignee_id: number | null;
    comments: BoardTaskComment[];
    subtasks: BoardTaskSubtask[];
    activities: BoardTaskActivity[];
    // Seconds of completed time entries and the recent entries themselves.
    // Only serialized by views that eager-load `tasks.timeEntries` (board).
    logged_seconds?: number;
    time_entries?: TimeEntry[];
    reporter: BoardMember | null;
    epic: BoardEpic | null;
    team: BoardTeam | null;
    assignee: BoardAssignee | null;
};

/**
 * Editable form values for the task detail drawer. Nullable IDs are
 * represented as select-safe string sentinels ('none' / 'unassigned').
 */
export type TaskFormValues = {
    title: string;
    description: string;
    type: TaskType;
    priority: TaskPriority;
    board_column_id: string;
    epic_id: string;
    assignee_id: string;
    due_date: string;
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

/**
 * Client-side quick filters for the board. Nullable IDs are represented as
 * select-safe string sentinels ('all' / 'none' / 'unassigned').
 */
export type BoardFilters = {
    search: string;
    myIssuesOnly: boolean;
    assigneeId: string; // 'all' | 'unassigned' | '<id>'
    type: string; // 'all' | TaskType
    epicId: string; // 'all' | 'none' | '<id>'
};

export type BoardProject = BoardProjectSummary & {
    board_columns: BoardColumnItem[];
    active_sprint: ActiveSprintSummary | null;
};

export type BoardPermissions = {
    createTask: boolean;
    updateTask: boolean;
    deleteTask: boolean;
    manageBoard: boolean;
};

export type BoardPageProps = {
    projects: BoardProjectSummary[];
    currentProject: BoardProject | null;
    epics: BoardEpic[];
    members: BoardMember[];
    canEdit: boolean;
    can: BoardPermissions;
};
