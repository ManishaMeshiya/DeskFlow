import { Head, Link } from '@inertiajs/react';
import { type BreadcrumbItem } from '@/types';
import { index, show } from '@/actions/App/Http/Controllers/TicketController';

type Props = {
    ticket: {
        id: number;
        subject: string;
        status: string;
    };
};

export default function TicketShow({ ticket }: Props) {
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
