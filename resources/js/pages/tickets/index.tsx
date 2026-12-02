import { Head, Link } from '@inertiajs/react';
import { type BreadcrumbItem } from '@/types';
import { index, show } from '@/actions/App/Http/Controllers/TicketController';

type Props = {
    tickets: {
        id: number;
        subject: string;
        status: string;
    }[];
};
const breadcrumbs: BreadcrumbItem[] = [{ title: 'Tickets', href: index().url }];
export default function TicketsIndex({ tickets }: Props) {
    return (
        <>
            <Head title="Tickets" />

            <div className="p-4">
                <h1 className="mb-4 text-2xl font-semibold">Tickets</h1>

                <ul className="space-y-2">
                    {tickets.map((ticket) => (
                        <li key={ticket.id} className="rounded-lg border p-3">
                            <Link
                                href={show(ticket.id)}
                                className="font-medium hover:underline"
                            >
                                {ticket.subject}
                            </Link>
                            <span className="ml-2 text-sm text-muted-foreground">
                                {ticket.status}
                            </span>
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
