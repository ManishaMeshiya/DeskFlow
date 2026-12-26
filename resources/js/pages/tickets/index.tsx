import { Head, Link } from '@inertiajs/react';
import { create, index } from '@/actions/App/Http/Controllers/TicketController';
import Pagination from '@/components/pagination';
import TicketCard from '@/components/ticket-card';
import TicketCardSkeleton from '@/components/ticket-card-skeleton';
import TicketFilters, {
    type TicketFilterValues,
} from '@/components/ticket-filters';
import TicketSummary from '@/components/ticket-summary';
import { useInertiaLoading } from '@/hooks/use-inertia-loading';
import { type BreadcrumbItem, type Paginated, type Ticket } from '@/types';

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
    const loading = useInertiaLoading();

    return (
        <>
            <Head title="Tickets" />

            <div className="p-4">
                {/* Header */}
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

                <TicketFilters
                    filters={filters}
                    statuses={statuses}
                    agents={agents}
                />
                <TicketSummary tickets={tickets.data} />

                {/* The ONE ticket list: skeletons while loading, otherwise empty state or cards */}
                {loading ? (
                    <div className="grid gap-3 md:grid-cols-2">
                        {Array.from({ length: 6 }, (_, i) => (
                            <TicketCardSkeleton key={i} />
                        ))}
                    </div>
                ) : tickets.data.length === 0 ? (
                    <p className="text-muted-foreground">
                        No tickets match these filters.
                    </p>
                ) : (
                    <div className="grid gap-3 md:grid-cols-2">
                        {tickets.data.map((ticket) => (
                            <TicketCard key={ticket.id} ticket={ticket} />
                        ))}
                    </div>
                )}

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
