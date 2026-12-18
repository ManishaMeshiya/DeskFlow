import { type Ticket } from '@/types';
import { Card, CardContent, CardHeader, CardTitle } from './ui/card';
import { Link } from '@inertiajs/react';
import StatusBadge from './status-badge';
import { show } from '@/actions/App/Http/Controllers/TicketController';

type props = {
    ticket: Ticket;
};

export default function TicketCard({ ticket }: props) {
    return (
        <Card>
            <CardHeader className="flex flex-row items-start justify-between gap-2">
                <div>
                    <p className="font-mono text-xs text-muted-foreground">
                        {ticket.number}
                    </p>
                    <CardTitle className="text-base">
                        <Link
                            href={show(ticket.id)}
                            className="hover:underline"
                        >
                            {ticket.subject}
                        </Link>
                    </CardTitle>
                </div>
                <StatusBadge status={ticket.status} />
            </CardHeader>
            <CardContent className="space-y-2 text-sm">
                <p className="text-muted-foreground">
                    {ticket.customer?.name} · Assigned to{' '}
                    {ticket.assignee?.name ?? 'nobody'} ·{' '}
                    {ticket.replies_count ?? 0} replies
                </p>

                {ticket.latest_reply && (
                    <p className="line-clamp-2 border-l-2 pl-2 italic">
                        {ticket.latest_reply.body}
                    </p>
                )}

                {ticket.tags && ticket.tags.length > 0 && (
                    <div className="flex flex-wrap gap-1">
                        {ticket.tags.map((tag) => (
                            <span
                                key={tag.id}
                                className="rounded px-1.5 py-0.5 text-xs text-white"
                                style={{ backgroundColor: tag.color }}
                            >
                                {tag.name}
                            </span>
                        ))}
                    </div>
                )}
            </CardContent>
        </Card>
    );
}
