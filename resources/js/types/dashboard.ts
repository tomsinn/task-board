import type { PageProps } from '@/types';
import type { BoardColumnColor, TaskPriority, TaskType } from '@/types/board';

export type DashboardStats = {
    myOpenCount: number;
    highPriorityCount: number;
    overdueCount: number;
    dueSoonCount: number;
    completedCount: number;
    totalCount: number;
};

export type DashboardTask = {
    id: number;
    key: string;
    title: string;
    priority: TaskPriority;
    type: TaskType;
    due_date: string | null;
    is_overdue: boolean;
    project: { id: number; name: string; key: string };
    column: { name: string; color: BoardColumnColor } | null;
};

export type DashboardProjectColumn = {
    id: number;
    name: string;
    color: BoardColumnColor;
    tasks_count: number;
    wip_limit: number | null;
};

export type DashboardProject = {
    id: number;
    name: string;
    key: string;
    total_tasks: number;
    completed_tasks: number;
    columns: DashboardProjectColumn[];
};

export type DashboardPageProps = PageProps & {
    stats: DashboardStats;
    myTasks: DashboardTask[];
    projects: DashboardProject[];
};
