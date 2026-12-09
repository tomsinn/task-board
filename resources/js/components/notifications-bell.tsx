import { usePage } from '@inertiajs/react';
import { Bell } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useNotifications } from '@/hooks/use-notifications';
import type { PageProps } from '@/types';

/**
 * Format an ISO-8601 timestamp as a short relative label ("5m ago").
 */
function formatTimestamp(value: string | null): string {
    if (value === null) {
        return '';
    }

    const date = new Date(value);
    const diffMinutes = Math.floor((Date.now() - date.getTime()) / 60_000);

    if (diffMinutes < 1) {
        return 'just now';
    }

    if (diffMinutes < 60) {
        return `${diffMinutes}m ago`;
    }

    const diffHours = Math.floor(diffMinutes / 60);

    if (diffHours < 24) {
        return `${diffHours}h ago`;
    }

    const diffDays = Math.floor(diffHours / 24);

    if (diffDays < 7) {
        return `${diffDays}d ago`;
    }

    return date.toLocaleDateString();
}

/**
 * Header bell showing the latest in-app notifications with an unread count
 * badge. Opening a notification marks it read and visits the project board.
 */
export function NotificationsBell() {
    const { notifications } = usePage<PageProps>().props;
    const { markAllAsRead, openNotification } = useNotifications();

    const unreadCount = notifications?.unreadCount ?? 0;
    const items = notifications?.items ?? [];

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="ghost"
                    size="icon"
                    className="group relative h-9 w-9 cursor-pointer"
                >
                    <Bell className="!size-5 opacity-80 group-hover:opacity-100" />
                    {unreadCount > 0 && (
                        <Badge className="absolute -top-0.5 -right-0.5 flex h-4 min-w-4 items-center justify-center rounded-full px-1 text-[10px] leading-none">
                            {unreadCount > 9 ? '9+' : unreadCount}
                        </Badge>
                    )}
                    <span className="sr-only">Notifications</span>
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-80">
                <div className="flex items-center justify-between gap-2 px-2 py-1.5">
                    <DropdownMenuLabel className="p-0">
                        Notifications
                    </DropdownMenuLabel>
                    {unreadCount > 0 && (
                        <button
                            type="button"
                            onClick={markAllAsRead}
                            className="cursor-pointer text-xs text-muted-foreground transition-colors hover:text-foreground"
                        >
                            Mark all as read
                        </button>
                    )}
                </div>
                <DropdownMenuSeparator />
                {items.length === 0 ? (
                    <p className="px-2 py-6 text-center text-sm text-muted-foreground">
                        You&apos;re all caught up!
                    </p>
                ) : (
                    <div className="max-h-80 overflow-y-auto">
                        {items.map((item) => (
                            <button
                                key={item.id}
                                type="button"
                                onClick={() => openNotification(item)}
                                className="flex w-full cursor-pointer items-start gap-2 rounded-md px-2 py-2 text-left text-sm transition-colors hover:bg-accent hover:text-accent-foreground"
                            >
                                <span
                                    className={`mt-1.5 h-2 w-2 shrink-0 rounded-full ${
                                        item.read_at === null
                                            ? 'bg-blue-500'
                                            : 'bg-transparent'
                                    }`}
                                />
                                <span className="flex-1">
                                    <span className="block leading-snug">
                                        {item.data.message}
                                    </span>
                                    <span className="mt-0.5 block text-xs text-muted-foreground">
                                        {formatTimestamp(item.created_at)}
                                    </span>
                                </span>
                            </button>
                        ))}
                    </div>
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
