export type TicketStatus = 'open' | 'pending' | 'resolved' | 'closed';

export type TicketPriority = 'low' | 'medium' | 'high';

export interface Ticket {
    id: number;
    number: string | null;
    subject: string;
    body?: string;
    status: TicketStatus;
    priority: TicketPriority | null;
    created_at: string;
}
