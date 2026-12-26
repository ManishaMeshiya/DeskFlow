export type TicketStatus = 'open' | 'pending' | 'resolved' | 'closed';

export type TicketPriority = 'low' | 'medium' | 'high';

export type UserSummary = {
    id: number;
    name: string;
};

export type Tag = {
    id: number;
    name: string;
    color: string;
};

export type Reply = {
    id: number;
    body: string;
    created_at: string;
};

export type Assignee = {
    id: number;
    name: string;
};

export type AttachmentItem = {
    id: number;
    name: string;
    is_image: boolean;
    status: 'pending' | 'processed' | 'failed';
    url: string;
    thumbnail_url: string | null;
};

export interface Ticket {
    id: number;
    number: string | null;
    subject: string;
    body?: string;
    status: TicketStatus;
    priority: TicketPriority | null;
    created_at: string;
    customer?: UserSummary;
    assignee?: UserSummary | null;
    latest_reply?: Reply | null;
    tags?: Tag[];
    replies_count?: number;
    is_overdue: boolean;
}
