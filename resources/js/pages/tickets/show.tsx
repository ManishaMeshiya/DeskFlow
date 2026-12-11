import { Head, Link } from '@inertiajs/react';
import { Activity, type BreadcrumbItem, type Ticket } from '@/types';
import { index, show } from '@/actions/App/Http/Controllers/TicketController';
import ActivityTimeline from '@/components/activity-timeline';

type Props = {
    ticket: Ticket;
    activities: Activity[];
};

export default function TicketShow({ ticket, activities }: Props) {
    return (
        <>
            <Head title={ticket.subject} />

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
