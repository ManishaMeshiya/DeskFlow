import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    Activity,
    Assignee,
    AttachmentItem,
    type BreadcrumbItem,
    type Ticket,
} from '@/types';
import {
    index,
    show,
    assignToMe,
    destroy,
} from '@/actions/App/Http/Controllers/TicketController';
import ActivityTimeline from '@/components/activity-timeline';
import ClaimTicketButton from '@/components/claim-ticket-button';
import AttachmentList from '@/components/attachment-list';
import ReplyThread from '@/components/reply-thread';

type TicketPermissions = {
    update: boolean;
    assign: boolean;
    delete: boolean;
    claim: boolean;
    reply: boolean;
};

type TicketReplies = {
    id: number;
    body: string;
    is_internal: boolean;
    user_id: number;
    author: { id: number; name: string };
    created_at: string;
};

type Props = {
    ticket: Ticket;
    assignee: Assignee;
    activities: Activity[];
    attachments: AttachmentItem[];
    replies: TicketReplies[];
    can: TicketPermissions;
};

export default function TicketShow({
    ticket,
    activities,
    can,
    assignee,
    replies,
    attachments,
}: Props) {
    const { auth } = usePage().props;
    const isMine = assignee?.id === auth.user?.id;
    const isUnassigned = !assignee;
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
                {/* Unassigned → Claim */}
                {isUnassigned && can.claim && (
                    <ClaimTicketButton
                        ticketId={ticket.id}
                        assigneeName={null}
                    />
                )}

                {/* Assigned to someone else → Reassign to me */}
                {!isUnassigned && !isMine && can.assign && (
                    <Link
                        href={assignToMe(ticket.id)}
                        method="post"
                        as="button"
                        preserveScroll
                        className="h-9 rounded-md border px-3 text-sm"
                    >
                        Reassign to me
                    </Link>
                )}

                {/* Assigned to me → just show it */}
                {isMine && (
                    <span className="inline-flex h-9 items-center rounded-md border px-3 text-sm text-muted-foreground">
                        Assigned to you
                    </span>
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
                <AttachmentList attachments={attachments} />
                <h1 className="mt-2 text-2xl font-semibold">
                    {ticket.subject}
                </h1>
                <p className="text-muted-foreground">Status: {ticket.status}</p>

                <section className="mt-8">
                    <h2 className="mb-4 text-lg font-semibold">Activity</h2>
                    <ActivityTimeline activities={activities} />
                </section>
                <ReplyThread
                    ticketId={ticket.id}
                    replies={replies}
                    canReply={can.reply}
                    currentUserId={auth.user?.id ?? null}
                />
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
