import { Head, Link, router, usePage } from '@inertiajs/react';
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
import { useState } from 'react';
import BulkCloseProgress from '@/components/bulk-close-progress';
import NewTicketListener from '@/components/new-ticket-banner';
import TicketBulkCloseController from '@/actions/App/Http/Controllers/TicketBulkCloseController';

type TicketPermissions = {
    create: boolean;
    bulkClose: boolean;
};

type BulkCloseState = {
    total: number;
    processed: number;
    failed: number;
    progress: number;
    finished: boolean;
};

type Props = {
    tickets: Paginated<Ticket>;
    filters: TicketFilterValues;
    agents: { id: number; name: string }[];
    statuses: { value: string; label: string }[];
    bulkClose: BulkCloseState | null;
    can: TicketPermissions;
};

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Tickets', href: index().url }];

export default function TicketsIndex({
    tickets,
    filters,
    agents,
    statuses,
    bulkClose,
    can,
}: Props) {
    const { auth } = usePage().props;
    const isStaff = auth.user.role !== 'customer';
    const loading = useInertiaLoading();
    const [selected, setSelected] = useState<Set<number>>(new Set());
    function toggle(id: number) {
        setSelected((previous) => {
            const next = new Set(previous);
            if (next.has(id)) {
                next.delete(id);
            } else {
                next.add(id);
            }
            return next;
        });
    }

    function toggleAllOnPage() {
        const pageIds = tickets.data.map((t) => t.id);
        const allSelected = pageIds.every((id) => selected.has(id));

        setSelected(allSelected ? new Set() : new Set(pageIds));
    }

    function closeSelected() {
        router.post(
            TicketBulkCloseController.url(),
            { ticket_ids: Array.from(selected) },
            {
                preserveScroll: true,
                onSuccess: () => setSelected(new Set()),
            },
        );
    }
    return (
        <>
            <Head title="Tickets" />
            {isStaff && auth.company && (
                <NewTicketListener companyId={auth.company.id} />
            )}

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
                {can.bulkClose && selected.size > 0 && (
                    <div className="mb-4 flex items-center justify-between rounded-lg border bg-muted/50 p-3 text-sm">
                        <span>{selected.size} selected</span>
                        <div className="flex gap-2">
                            <button
                                type="button"
                                onClick={toggleAllOnPage}
                                className="h-8 rounded-md border px-3 hover:bg-accent"
                            >
                                Select all on page
                            </button>
                            <button
                                type="button"
                                onClick={closeSelected}
                                className="h-8 rounded-md bg-primary px-3 text-primary-foreground"
                            >
                                Close selected
                            </button>
                        </div>
                    </div>
                )}
                <BulkCloseProgress state={bulkClose} />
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
                            <div key={ticket.id} className="relative">
                                {can.bulkClose && (
                                    <input
                                        type="checkbox"
                                        checked={selected.has(ticket.id)}
                                        onChange={() => toggle(ticket.id)}
                                        className="absolute top-3 right-3 z-10 size-4"
                                        aria-label={`Select ticket ${ticket.number}`}
                                    />
                                )}
                                <TicketCard key={ticket.id} ticket={ticket} />
                            </div>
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
