import { useMemo } from 'react';
import { type Ticket, type TicketStatus } from '@/types';

type Props = {
    tickets: Ticket[];
};

export default function TicketSummary({ tickets }: Props) {
    const counts = useMemo(() => {
        const result: Partial<Record<TicketStatus, number>> = {};

        for (const ticket of tickets) {
            result[ticket.status] = (result[ticket.status] ?? 0) + 1;
        }

        return result;
    }, [tickets]);

    const overdue = useMemo(
        () => tickets.filter((ticket) => ticket.is_overdue).length,
        [tickets],
    );

    return (
        <div className="mb-4 flex flex-wrap gap-3 text-sm text-muted-foreground">
            <span>Open: {counts.open ?? 0}</span>
            <span>Pending: {counts.pending ?? 0}</span>
            <span>Resolved: {counts.resolved ?? 0}</span>
            <span>Closed: {counts.closed ?? 0}</span>
            {overdue > 0 && (
                <span className="font-medium text-red-600">
                    Overdue: {overdue}
                </span>
            )}
        </div>
    );
}
