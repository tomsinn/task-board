export type AppNotificationKind = 'task_assigned' | 'task_commented';

/**
 * The payload stored on a database notification, as returned by the
 * notification classes' toArray() methods.
 */
export type AppNotificationData = {
    kind: AppNotificationKind;
    task_id: number;
    task_key: string;
    task_title: string;
    project_id: number;
    project_name: string;
    actor_name: string;
    message: string;
    comment_excerpt?: string;
};

export type AppNotificationItem = {
    id: string;
    data: AppNotificationData;
    read_at: string | null;
    created_at: string | null;
};

export type AppNotificationsState = {
    unreadCount: number;
    items: AppNotificationItem[];
};
