import { useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import { type BreadcrumbItem, type Ticket } from '@/types';
import StatusBadge from '@/components/status-badge';
import { index, show } from '@/actions/App/Http/Controllers/TicketController';

type Props = {
    tickets: Ticket[];
};

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Tickets', href: index().url }];
export default function TicketsIndex({ tickets }: Props) {
    const [showClosed, setShowClosed] = useState(true);
    const filteredTickets = showClosed
        ? tickets
        : tickets.filter((ticket) => ticket.status === 'open');
    return (
        <>
            <Head title="Tickets" />

            <div className="p-4">
                <div className="mb-4 flex items-center justify-between">
                    <h1 className="text-2xl font-semibold">Tickets</h1>

                    <button
                        onClick={() => setShowClosed((previous) => !previous)}
                        className="rounded-md border px-3 py-1.5 text-sm hover:bg-accent"
                    >
                        {showClosed
                            ? 'Hide closed Tickets'
                            : 'Show all Tickets'}
                    </button>
                </div>

                {filteredTickets.length === 0 && (
                    <p className="text-muted-foreground">No open tickets 🎉</p>
                )}

                <ul className="space-y-2">
                    {filteredTickets.map((ticket) => (
                        <li key={ticket.id} className="rounded-lg border p-3">
                            <Link
                                href={show(ticket.id)}
                                className="font-medium hover:underline"
                            >
                                {ticket.subject}
                            </Link>
                            <StatusBadge status={ticket.status} />
                        </li>
                    ))}
                </ul>
            </div>
        </>
    );
}
TicketsIndex.layout = {
    breadcrumbs,
};
