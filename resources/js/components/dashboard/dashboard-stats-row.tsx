import { AlertCircle, CheckCircle2, ListTodo } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import type { DashboardStats } from '@/types';

type Props = {
    stats: DashboardStats;
};

export function DashboardStatsRow({ stats }: Props) {
    const completionPercent =
        stats.totalCount > 0
            ? Math.round((stats.completedCount / stats.totalCount) * 100)
            : 0;

    return (
        <div className="grid gap-4 md:grid-cols-3">
            <div className="flex flex-col justify-between rounded-xl border bg-card p-5 shadow-xs">
                <div className="flex items-center justify-between text-muted-foreground">
                    <span className="text-sm font-medium">My Open Tasks</span>
                    <ListTodo className="size-4" />
                </div>
                <div className="mt-3 flex items-baseline justify-between">
                    <span className="text-3xl font-bold tracking-tight">
                        {stats.myOpenCount}
                    </span>
                    {stats.highPriorityCount > 0 && (
                        <Badge variant="secondary" className="text-xs">
                            {stats.highPriorityCount} high priority
                        </Badge>
                    )}
                </div>
            </div>

            <div className="flex flex-col justify-between rounded-xl border bg-card p-5 shadow-xs">
                <div className="flex items-center justify-between text-muted-foreground">
                    <span className="text-sm font-medium">
                        Overdue &amp; Due Soon
                    </span>
                    <AlertCircle
                        className={cn(
                            'size-4',
                            stats.overdueCount > 0 && 'text-destructive',
                        )}
                    />
                </div>
                <div className="mt-3 flex items-baseline justify-between">
                    <span
                        className={cn(
                            'text-3xl font-bold tracking-tight',
                            stats.overdueCount > 0 && 'text-destructive',
                        )}
                    >
                        {stats.overdueCount}
                    </span>
                    <span className="text-xs text-muted-foreground">
                        {stats.dueSoonCount} due in next 7 days
                    </span>
                </div>
            </div>

            <div className="flex flex-col justify-between rounded-xl border bg-card p-5 shadow-xs">
                <div className="flex items-center justify-between text-muted-foreground">
                    <span className="text-sm font-medium">
                        Overall Progress
                    </span>
                    <CheckCircle2 className="size-4 text-emerald-500" />
                </div>
                <div className="mt-3">
                    <div className="flex items-baseline justify-between">
                        <span className="text-3xl font-bold tracking-tight">
                            {completionPercent}%
                        </span>
                        <span className="text-xs text-muted-foreground">
                            {stats.completedCount} / {stats.totalCount} done
                        </span>
                    </div>
                    <div className="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-muted">
                        <div
                            className="h-full rounded-full bg-primary transition-all"
                            style={{ width: `${completionPercent}%` }}
                        />
                    </div>
                </div>
            </div>
        </div>
    );
}
