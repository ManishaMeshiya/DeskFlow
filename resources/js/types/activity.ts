export type ActivityEvent =
    | 'created'
    | 'status_changed'
    | 'assigned'
    | 'replied'
    | 'tagged'
    | 'attachment_added';

export type Activity = {
    id: number;
    event: ActivityEvent;
    description: string;
    properties: Record<string, string> | null;
    created_at: string;
    causer: { id: number; name: string } | null;
};
