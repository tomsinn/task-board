import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import type { PreviewTask } from '@/lib/welcome-preview-data';

/**
 * A single task card inside BoardPreview's kanban columns.
 */
export function PreviewTaskCard({ task }: { task: PreviewTask }) {
    return (
        <div className="rounded-md border bg-card p-2.5 shadow-xs">
            <div className="flex items-center gap-1.5">
                <span className={cn('size-2 rounded-full', task.dot)} />
                <span className="font-mono text-xs text-muted-foreground">
                    {task.key}
                </span>
            </div>
            <p
                className={cn(
                    'mt-1 line-clamp-2 text-xs font-medium',
                    task.completed && 'text-muted-foreground line-through',
                )}
            >
                {task.title}
            </p>
            <Badge variant="outline" className="mt-1.5 text-[10px]">
                {task.badge}
            </Badge>
        </div>
    );
}
