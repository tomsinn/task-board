import { Head, usePage } from '@inertiajs/react';
import { AssignedTasksCard } from '@/components/dashboard/assigned-tasks-card';
import { DashboardStatsRow } from '@/components/dashboard/dashboard-stats-row';
import { ProjectBoardsCard } from '@/components/dashboard/project-boards-card';
import { dashboard } from '@/routes';
import type { DashboardPageProps } from '@/types/dashboard';

export default function Dashboard() {
    const { stats, myTasks, projects } = usePage<DashboardPageProps>().props;

    return (
        <>
            <Head title="Dashboard" />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                <DashboardStatsRow stats={stats} />
                <div className="grid flex-1 gap-4 lg:grid-cols-5">
                    <AssignedTasksCard tasks={myTasks} />
                    <ProjectBoardsCard projects={projects} />
                </div>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
