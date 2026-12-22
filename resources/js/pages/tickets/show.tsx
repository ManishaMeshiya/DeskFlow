import { Head, Link, router } from '@inertiajs/react';
import { Activity, type BreadcrumbItem, type Ticket } from '@/types';
import {
    index,
    show,
    assignToMe,
    destroy,
} from '@/actions/App/Http/Controllers/TicketController';
import ActivityTimeline from '@/components/activity-timeline';

type TicketPermissions = {
    update: boolean;
    assign: boolean;
    delete: boolean;
};

type Props = {
    ticket: Ticket;
    activities: Activity[];
    can: TicketPermissions;
};

export default function TicketShow({ ticket, activities, can }: Props) {
    function deleteTicket() {
        if (
            confirm(
                `Delete ticket ${ticket.number}? It can be restored for 90 days.`,
            )
        ) {
            router.delete(destroy(ticket.id).url);
        }
    }
    return (
        <>
            <Head title={ticket.subject} />
            <div className="flex gap-2 p-4">
                {can.assign && (
                    <Link
                        href={assignToMe(ticket.id)}
                        method="post"
                        as="button"
                        preserveScroll
                        className="h-9 rounded-md border px-3 text-sm hover:bg-accent"
                    >
                        Assign to me
                    </Link>
                )}

                {can.delete && (
                    <button
                        type="button"
                        onClick={deleteTicket}
                        className="h-9 rounded-md border border-red-300 px-3 text-sm text-red-600 hover:bg-red-50"
                    >
                        Delete
                    </button>
                )}
            </div>
            <div className="p-4">
                <Link href={index()} className="text-sm hover:underline">
                    ← Back to tickets
                </Link>
                <h1 className="mt-2 text-2xl font-semibold">
                    {ticket.subject}
                </h1>
                <p className="text-muted-foreground">Status: {ticket.status}</p>

                <section className="mt-8">
                    <h2 className="mb-4 text-lg font-semibold">Activity</h2>
                    <ActivityTimeline activities={activities} />
                </section>
            </div>
        </>
    );
}

TicketShow.layout = ({ ticket }: Props) => ({
    breadcrumbs: [
        { title: 'Tickets', href: index().url },
        { title: `#${ticket.id}`, href: show(ticket.id).url },
    ] satisfies BreadcrumbItem[],
});
