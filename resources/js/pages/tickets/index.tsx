import { useState } from 'react';
import { Head } from '@inertiajs/react';
import { type BreadcrumbItem, type Ticket } from '@/types';
import { index } from '@/actions/App/Http/Controllers/TicketController';
import TicketCard from '@/components/ticket-card';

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
                        <TicketCard key={ticket.id} ticket={ticket} />
                    ))}
                </ul>
            </div>
        </>
    );
}
TicketsIndex.layout = {
    breadcrumbs,
};
