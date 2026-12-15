import { useState } from 'react';
import { Head } from '@inertiajs/react';
import { type BreadcrumbItem, type Ticket, type Paginated } from '@/types';
import { index } from '@/actions/App/Http/Controllers/TicketController';
import TicketCard from '@/components/ticket-card';
import Pagination from '@/components/pagination';
import TicketFilters, {
    type TicketFilterValues,
} from '@/components/ticket-filters';
import TicketSummary from '@/components/ticket-summary';

type Props = {
    tickets: Paginated<Ticket>;
    filters: TicketFilterValues;
    agents: { id: number; name: string }[];
    statuses: { value: string; label: string }[];
};

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Tickets', href: index().url }];
export default function TicketsIndex({
    tickets,
    filters,
    agents,
    statuses,
}: Props) {
    const [showClosed, setShowClosed] = useState(true);
    const filteredTickets = showClosed
        ? tickets.data
        : tickets.data.filter((ticket) => ticket.status === 'open');
    return (
        <>
            <Head title="Tickets" />

            <div className="p-4">
                <TicketFilters
                    filters={filters}
                    statuses={statuses}
                    agents={agents}
                />
                <TicketSummary tickets={tickets.data} />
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

                <Pagination
                    links={tickets.links}
                    from={tickets.from}
                    to={tickets.to}
                    total={tickets.total}
                />
            </div>
        </>
    );
}
TicketsIndex.layout = {
    breadcrumbs,
};
