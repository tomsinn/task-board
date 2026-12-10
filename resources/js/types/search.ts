import type { TaskPriority, TaskType } from './board';

export type GlobalSearchProject = {
    id: number;
    name: string;
    key: string;
};

export type GlobalSearchEpic = {
    id: number;
    name: string;
    project_id: number;
    project_name: string;
    project_key: string;
};

export type GlobalSearchTask = {
    id: number;
    key: string;
    title: string;
    type: TaskType;
    priority: TaskPriority;
    project_id: number;
    project_name: string;
    project_key: string;
    column_name: string | null;
};

export type GlobalSearchResults = {
    projects: GlobalSearchProject[];
    epics: GlobalSearchEpic[];
    tasks: GlobalSearchTask[];
};
