import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import {
    columnColorDotClass,
    taskPriorityBadge,
    taskTypeBadge,
} from '@/lib/board-utils';
import { cn } from '@/lib/utils';
import boardRoutes from '@/routes/board';
import type { DashboardTask } from '@/types';

type Props = {
    tasks: DashboardTask[];
};

export function AssignedTasksCard({ tasks }: Props) {
    return (
        <div className="flex flex-col rounded-xl border bg-card p-5 shadow-xs lg:col-span-3">
            <div className="mb-4 flex items-center justify-between">
                <h2 className="text-base font-semibold">Assigned to Me</h2>
                <Link
                    href={boardRoutes.show.url()}
                    className="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                >
                    Open board
                    <ArrowRight className="size-3.5" />
                </Link>
            </div>

            {tasks.length === 0 ? (
                <div className="flex flex-1 flex-col items-center justify-center py-8 text-center text-sm text-muted-foreground">
                    You have no open tasks assigned right now.
                </div>
            ) : (
                <div className="divide-y">
                    {tasks.map((task) => {
                        const type = taskTypeBadge(task.type);
                        const priority = taskPriorityBadge(task.priority);
                        const TypeIcon = type.icon;
                        const PriorityIcon = priority.icon;

                        return (
                            <Link
                                key={task.id}
                                href={boardRoutes.show.url({
                                    project: task.project.id,
                                })}
                                className="flex items-center justify-between gap-3 rounded-md px-2 py-2.5 transition-colors hover:bg-muted/40"
                            >
                                <div className="flex min-w-0 items-center gap-2.5">
                                    <TypeIcon
                                        className={cn(
                                            'size-4 shrink-0',
                                            type.className,
                                        )}
                                    />
                                    <span className="shrink-0 font-mono text-xs text-muted-foreground">
                                        {task.key}
                                    </span>
                                    <span className="truncate text-sm font-medium">
                                        {task.title}
                                    </span>
                                </div>

                                <div className="flex shrink-0 items-center gap-2">
                                    {task.column && (
                                        <Badge
                                            variant="outline"
                                            className="gap-1.5 text-xs font-normal"
                                        >
                                            <span
                                                className={cn(
                                                    'size-1.5 rounded-full',
                                                    columnColorDotClass[
                                                        task.column.color
                                                        ] ?? 'bg-gray-400',
                                                )}
                                            />
                                            {task.column.name}
                                        </Badge>
                                    )}
                                    {task.due_date && (
                                        <span
                                            className={cn(
                                                'font-mono text-xs',
                                                task.is_overdue
                                                    ? 'font-medium text-destructive'
                                                    : 'text-muted-foreground',
                                            )}
                                        >
                                            {task.due_date}
                                        </span>
                                    )}
                                    <PriorityIcon
                                        className={cn(
                                            'size-3.5',
                                            priority.className,
                                        )}
                                    />
                                </div>
                            </Link>
                        );
                    })}
                </div>
            )}
        </div>
    );
}
