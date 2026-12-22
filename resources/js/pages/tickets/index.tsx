import { Head, Link } from '@inertiajs/react';
import { type BreadcrumbItem, type Ticket, type Paginated } from '@/types';
import { create, index } from '@/actions/App/Http/Controllers/TicketController';
import TicketCard from '@/components/ticket-card';
import Pagination from '@/components/pagination';
import TicketFilters, {
    type TicketFilterValues,
} from '@/components/ticket-filters';
import TicketSummary from '@/components/ticket-summary';

type TicketPermissions = {
    create: boolean;
};

type Props = {
    tickets: Paginated<Ticket>;
    filters: TicketFilterValues;
    agents: { id: number; name: string }[];
    statuses: { value: string; label: string }[];
    can: TicketPermissions;
};

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Tickets', href: index().url }];
export default function TicketsIndex({
    tickets,
    filters,
    agents,
    statuses,
    can,
}: Props) {
    const filteredTickets = tickets.data;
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

                    {can.create && (
                        <Link
                            href={create()}
                            className="h-9 rounded-md bg-primary px-4 text-sm leading-9 text-primary-foreground"
                        >
                            New ticket
                        </Link>
                    )}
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
