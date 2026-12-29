export type NotificationItem = {
    id: string;
    message: string;
    ticket_id: number | null;
    read: boolean;
    created_at: string;
};

export type NotificationsData = {
    unread_count: number;
    items: NotificationItem[];
};
