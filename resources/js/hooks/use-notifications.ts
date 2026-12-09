import { router } from '@inertiajs/react';
import { useCallback } from 'react';
import NotificationController from '@/actions/App/Http/Controllers/NotificationController';
import boardRoutes from '@/routes/board';
import type { AppNotificationItem } from '@/types';

export type UseNotificationsReturn = {
    markAsRead: (notificationId: string) => void;
    markAllAsRead: () => void;
    openNotification: (item: AppNotificationItem) => void;
};

/**
 * Owns the Inertia mutations behind the header notification bell: marking a
 * single notification read, marking every unread notification read, and
 * opening a notification by visiting its project board (marking it read
 * first when it is still unread).
 */
export function useNotifications(): UseNotificationsReturn {
    const markAsRead = useCallback((notificationId: string): void => {
        router.patch(
            NotificationController.markAsRead.url({
                notification: notificationId,
            }),
            {},
            { preserveScroll: true, preserveState: true },
        );
    }, []);

    const markAllAsRead = useCallback((): void => {
        router.post(
            NotificationController.markAllAsRead.url(),
            {},
            { preserveScroll: true, preserveState: true },
        );
    }, []);

    const openNotification = useCallback((item: AppNotificationItem): void => {
        const goToBoard = (): void => {
            router.visit(
                boardRoutes.show.url({ project: item.data.project_id }),
            );
        };

        if (item.read_at !== null) {
            goToBoard();

            return;
        }

        router.patch(
            NotificationController.markAsRead.url({ notification: item.id }),
            {},
            { preserveScroll: true, preserveState: true, onSuccess: goToBoard },
        );
    }, []);

    return { markAsRead, markAllAsRead, openNotification };
}
