import { Head, router, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { BoardEmptyState } from '@/components/board/board-empty-state';
import { BoardNavToggle } from '@/components/board/board-nav-toggle';
import { ProjectSwitcher } from '@/components/board/project-switcher';
import { CompleteSprintDialog } from '@/components/backlog/complete-sprint-dialog';
import { CreateSprintDialog } from '@/components/backlog/create-sprint-dialog';
import { SprintSection } from '@/components/backlog/sprint-section';
import { Button } from '@/components/ui/button';
import { useBacklog } from '@/hooks/use-backlog';
import { formatSprintDateRange } from '@/lib/sprint-utils';
import type { PageProps } from '@/types';
import type { BacklogPageProps, SprintItem } from '@/types/sprint';
import boardRoutes from '@/routes/board';

export default function BoardBacklog() {
    const pageProps = usePage<PageProps & BacklogPageProps>().props;
    const {
        projects,
        currentProject,
        activeSprint,
        planningSprints,
        backlogTasks,
        columns,
        canEdit,
    } = pageProps;
    const can = pageProps.can ?? {
        createSprint: canEdit,
        manageSprints: canEdit,
    };
    const backlog = useBacklog(currentProject?.id ?? 0);

    const [createOpen, setCreateOpen] = useState(false);
    const [completingSprint, setCompletingSprint] = useState<SprintItem | null>(
        null,
    );

    const sprintOptions = useMemo<SprintItem[]>(() => {
        const options: SprintItem[] = [];

        if (activeSprint !== null) {
            options.push(activeSprint);
        }

        return [...options, ...planningSprints];
    }, [activeSprint, planningSprints]);

    if (currentProject === null) {
        return (
            <>
                <Head title="Backlog" />
                <BoardEmptyState />
            </>
        );
    }

    return (
        <>
            <Head title={`Backlog — ${currentProject.name}`} />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <div className="flex items-center gap-2">
                    <ProjectSwitcher
                        projects={projects}
                        currentProject={currentProject}
                        onSelectProject={(projectId) =>
                            router.get(
                                boardRoutes.backlog.url({
                                    project: projectId,
                                }),
                            )
                        }
                    />
                    <BoardNavToggle
                        boardUrl={boardRoutes.show.url({
                            project: currentProject.id,
                        })}
                        backlogUrl={boardRoutes.backlog.url({
                            project: currentProject.id,
                        })}
                        active="backlog"
                    />
                    {can.createSprint && (
                        <Button
                            variant="outline"
                            onClick={() => setCreateOpen(true)}
                            data-testid="backlog-create-sprint"
                        >
                            + Create sprint
                        </Button>
                    )}
                </div>

                <div className="flex flex-1 flex-col gap-3 overflow-y-auto pb-4">
                    {activeSprint !== null && (
                        <SprintSection
                            title={activeSprint.name}
                            tasks={activeSprint.tasks}
                            columns={columns}
                            sprintOptions={sprintOptions}
                            canEdit={can.manageSprints}
                            goal={activeSprint.goal}
                            dateRange={formatSprintDateRange(
                                activeSprint.starts_at,
                                activeSprint.ends_at,
                            )}
                            showComplete={can.manageSprints}
                            onComplete={() => setCompletingSprint(activeSprint)}
                            onAssignTask={backlog.assignTaskSprint}
                        />
                    )}

                    {planningSprints.map((sprint) => (
                        <SprintSection
                            key={sprint.id}
                            title={sprint.name}
                            tasks={sprint.tasks}
                            columns={columns}
                            sprintOptions={sprintOptions}
                            canEdit={can.manageSprints}
                            goal={sprint.goal}
                            dateRange={formatSprintDateRange(
                                sprint.starts_at,
                                sprint.ends_at,
                            )}
                            defaultOpen={false}
                            showStart={can.manageSprints}
                            onStart={() => backlog.startSprint(sprint.id)}
                            onAssignTask={backlog.assignTaskSprint}
                        />
                    ))}

                    <SprintSection
                        title="Backlog"
                        tasks={backlogTasks}
                        columns={columns}
                        sprintOptions={sprintOptions}
                        canEdit={can.manageSprints}
                        onAssignTask={backlog.assignTaskSprint}
                    />
                </div>
            </div>

            {can.createSprint && (
                <CreateSprintDialog
                    projectId={currentProject.id}
                    open={createOpen}
                    onOpenChange={setCreateOpen}
                />
            )}

            {completingSprint !== null && (
                <CompleteSprintDialog
                    projectId={currentProject.id}
                    sprint={completingSprint}
                    columns={columns}
                    planningSprints={planningSprints}
                    open={true}
                    onOpenChange={(open) => {
                        if (!open) {
                            setCompletingSprint(null);
                        }
                    }}
                />
            )}
        </>
    );
}

BoardBacklog.layout = {
    breadcrumbs: [
        {
            title: 'Backlog',
            href: boardRoutes.backlog.url(),
        },
    ],
};
