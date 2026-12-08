import { Link } from '@inertiajs/react';
import { FolderKanban } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { columnColorDotClass } from '@/lib/board-utils';
import { cn } from '@/lib/utils';
import boardRoutes from '@/routes/board';
import type { DashboardProject } from '@/types';

type Props = {
    projects: DashboardProject[];
};

export function ProjectBoardsCard({ projects }: Props) {
    return (
        <div className="flex flex-col rounded-xl border bg-card p-5 shadow-xs lg:col-span-2">
            <div className="mb-4 flex items-center justify-between">
                <h2 className="text-base font-semibold">Project Boards</h2>
                <FolderKanban className="size-4 text-muted-foreground" />
            </div>

            {projects.length === 0 ? (
                <div className="flex flex-1 flex-col items-center justify-center py-8 text-center text-sm text-muted-foreground">
                    No projects assigned to your teams yet.
                </div>
            ) : (
                <div className="flex flex-col gap-3">
                    {projects.map((project) => {
                        const completionPercent =
                            project.total_tasks > 0
                                ? Math.round(
                                      (project.completed_tasks /
                                          project.total_tasks) *
                                          100,
                                  )
                                : 0;

                        return (
                            <Link
                                key={project.id}
                                href={boardRoutes.show.url({
                                    project: project.id,
                                })}
                                className="flex flex-col gap-2.5 rounded-lg border p-3.5 transition-colors hover:bg-muted/40"
                            >
                                <div className="flex items-center justify-between gap-2">
                                    <div className="flex min-w-0 items-center gap-2">
                                        <Badge
                                            variant="secondary"
                                            className="shrink-0 font-mono text-xs"
                                        >
                                            {project.key}
                                        </Badge>
                                        <span className="truncate text-sm font-medium">
                                            {project.name}
                                        </span>
                                    </div>
                                    <span className="shrink-0 font-mono text-xs text-muted-foreground">
                                        {project.completed_tasks}/
                                        {project.total_tasks} (
                                        {completionPercent}
                                        %)
                                    </span>
                                </div>

                                <div className="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                                    <div
                                        className="h-full rounded-full bg-primary transition-all"
                                        style={{
                                            width: `${completionPercent}%`,
                                        }}
                                    />
                                </div>

                                <div className="flex flex-wrap gap-2">
                                    {project.columns.map((column) => (
                                        <span
                                            key={column.id}
                                            className="inline-flex items-center gap-1 text-xs text-muted-foreground"
                                        >
                                            <span
                                                className={cn(
                                                    'size-1.5 rounded-full',
                                                    columnColorDotClass[
                                                        column.color
                                                    ] ?? 'bg-gray-400',
                                                )}
                                            />
                                            {column.name}: {column.tasks_count}
                                        </span>
                                    ))}
                                </div>
                            </Link>
                        );
                    })}
                </div>
            )}
        </div>
    );
}
