import { useForm } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import { store } from '@/actions/App/Http/Controllers/TicketReplyController';
import { cn } from '@/lib/utils';

export type ReplyItem = {
    id: number;
    body: string;
    is_internal: boolean;
    created_at: string;
    author: { id: number; name: string } | null;
};

type Props = {
    ticketId: number;
    replies: ReplyItem[];
    canReply: boolean;
    currentUserId: number | null;
    typingName: string | null;
    onTyping: () => void;
};

export default function ReplyThread({
    ticketId,
    replies,
    canReply,
    currentUserId,
    typingName,
    onTyping,
}: Props) {
    const scrollBoxRef = useRef<HTMLDivElement>(null);
    const previousCount = useRef(0);
    const form = useForm({ body: '' });

    // Scroll to the newest reply when the thread loads, and whenever a new reply arrives
    useEffect(() => {
        const box = scrollBoxRef.current;

        if (box === null) {
            return;
        }

        const isFirstRender = previousCount.current === 0;
        const hasNewReply = replies.length > previousCount.current;
        const nearBottom =
            box.scrollHeight - box.scrollTop - box.clientHeight < 100;
        if (isFirstRender || (hasNewReply && nearBottom)) {
            box.scrollTo({
                top: box.scrollHeight,
                behavior: isFirstRender ? 'auto' : 'smooth',
            });
        }

        previousCount.current = replies.length;
    }, [replies.length]);

    function submit(e: React.FormEvent) {
        e.preventDefault();
        form.post(store(ticketId).url, {
            preserveScroll: true,
            onSuccess: () => form.reset('body'),
        });
    }

    return (
        <section className="space-y-3">
            <h2 className="text-lg font-semibold">Conversation</h2>

            <div
                ref={scrollBoxRef}
                className="max-h-96 space-y-3 overflow-y-auto rounded-lg border p-3"
            >
                {replies.length === 0 && (
                    <p className="text-sm text-muted-foreground">
                        No replies yet.
                    </p>
                )}

                {replies.map((reply) => {
                    const isMine = reply.author?.id === currentUserId;

                    return (
                        <div
                            key={reply.id}
                            className={cn(
                                'flex',
                                isMine ? 'justify-end' : 'justify-start',
                            )}
                        >
                            <div
                                className={cn(
                                    'max-w-[80%] rounded-lg px-3 py-2 text-sm',
                                    isMine
                                        ? 'bg-primary text-primary-foreground'
                                        : 'bg-muted',
                                    reply.is_internal &&
                                        'border border-amber-400 bg-amber-50 text-amber-900',
                                )}
                            >
                                <p className="mb-1 text-xs opacity-75">
                                    {reply.author?.name ?? 'Unknown'}
                                    {reply.is_internal && ' · internal note'}
                                </p>
                                <p className="whitespace-pre-line">
                                    {reply.body}
                                </p>
                            </div>
                        </div>
                    );
                })}
            </div>

            <p className="h-4 text-xs text-muted-foreground" aria-live="polite">
                {typingName && `${typingName} is typing…`}
            </p>

            {canReply && (
                <form onSubmit={submit} className="space-y-2">
                    <textarea
                        value={form.data.body}
                        onChange={(e) => {
                            form.setData('body', e.target.value);
                            onTyping();
                        }}
                        rows={3}
                        placeholder="Write a reply…"
                        className="w-full rounded-md border bg-background px-3 py-2 text-sm"
                    />
                    {form.errors.body && (
                        <p className="text-sm text-red-600">
                            {form.errors.body}
                        </p>
                    )}
                    <button
                        type="submit"
                        disabled={
                            form.processing || form.data.body.trim() === ''
                        }
                        className="h-9 rounded-md bg-primary px-4 text-sm text-primary-foreground disabled:opacity-50"
                    >
                        {form.processing ? 'Sending…' : 'Send reply'}
                    </button>
                </form>
            )}
        </section>
    );
}
