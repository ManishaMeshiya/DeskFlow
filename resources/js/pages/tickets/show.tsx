import { Head, Link, router, usePage } from '@inertiajs/react';
import { useEcho } from '@laravel/echo-react'; // NEW
import { useCallback, useMemo, useState } from 'react'; // NEW
import {
    Activity,
    Assignee,
    AttachmentItem,
    type BreadcrumbItem,
    type ReplyPostedEvent, // NEW
    type Ticket,
    type TicketReply, // NEW (was the local TicketReplies type)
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
import TicketViewers from '@/components/ticket-viewers'; // NEW
import { useTypingIndicator } from '@/hooks/use-typing-indicator'; // NEW

type TicketPermissions = {
    update: boolean;
    assign: boolean;
    delete: boolean;
    claim: boolean;
    reply: boolean;
    viewInternalNotes: boolean; // NEW
};

type Props = {
    ticket: Ticket;
    assignee: Assignee;
    activities: Activity[];
    attachments: AttachmentItem[];
    replies: TicketReply[];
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

    // NEW: replies that arrived over the WebSocket after the page loaded
    const [liveReplies, setLiveReplies] = useState<TicketReply[]>([]);

    // NEW: add a reply unless we already have it
    const addReply = useCallback((reply: TicketReply) => {
        setLiveReplies((prev) =>
            prev.some((r) => r.id === reply.id) ? prev : [...prev, reply],
        );
    }, []);

    // NEW: public replies on private-ticket.{id}
    const { channel } = useEcho<ReplyPostedEvent>(
        `ticket.${ticket.id}`,
        '.reply.posted',
        (e) => addReply(e.reply),
    );

    // NEW: server replies + live ones, duplicates removed by id
    const allReplies = useMemo(() => {
        const known = new Set(replies.map((r) => r.id));
        return [...replies, ...liveReplies.filter((r) => !known.has(r.id))];
    }, [replies, liveReplies]);

    // NEW: "X is typing…" via whispers
    const { typingName, notifyTyping } = useTypingIndicator(channel, {
        id: auth.user?.id ?? 0,
        name: auth.user?.name ?? '',
    });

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

                {/* NEW: who else is viewing + live internal notes (staff only) */}
                {can.viewInternalNotes && auth.user && (
                    <div className="mt-2">
                        <TicketViewers
                            ticketId={ticket.id}
                            currentUserId={auth.user.id}
                            onInternalNote={addReply}
                        />
                    </div>
                )}

                <section className="mt-8">
                    <h2 className="mb-4 text-lg font-semibold">Activity</h2>
                    <ActivityTimeline activities={activities} />
                </section>
                <ReplyThread
                    ticketId={ticket.id}
                    replies={allReplies} // CHANGED: was replies
                    canReply={can.reply}
                    currentUserId={auth.user?.id ?? null}
                    typingName={typingName} // NEW
                    onTyping={notifyTyping} // NEW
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
