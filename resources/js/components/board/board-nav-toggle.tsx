import { Link } from '@inertiajs/react';
import { cn } from '@/lib/utils';

type Props = {
    /** URLs for the Board and Backlog views of the current project. */
    boardUrl: string;
    backlogUrl: string;
    active: 'board' | 'backlog';
};

/**
 * Board / Backlog navigation toggle shown in the project header.
 */
export function BoardNavToggle({ boardUrl, backlogUrl, active }: Props) {
    const itemClass = (isActive: boolean): string =>
        cn(
            'rounded-md px-3 py-1.5 text-sm font-medium transition-colors',
            isActive
                ? 'bg-muted text-foreground'
                : 'text-muted-foreground hover:text-foreground',
        );

    return (
        <nav
            className="flex items-center gap-1 rounded-lg border bg-card p-1"
            data-testid="board-nav-toggle"
        >
            <Link href={boardUrl} className={itemClass(active === 'board')}>
                Board
            </Link>
            <Link href={backlogUrl} className={itemClass(active === 'backlog')}>
                Backlog
            </Link>
        </nav>
    );
}
