import { useEchoPresence } from '@laravel/echo-react';
import { useEffect, useState } from 'react';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useInitials } from '@/hooks/use-initials';
import { type ReplyPostedEvent, type TicketReply, type Viewer } from '@/types';

type Props = {
    ticketId: number;
    currentUserId: number;
    onInternalNote: (reply: TicketReply) => void;
};

export default function TicketViewers({
    ticketId,
    currentUserId,
    onInternalNote,
}: Props) {
    const [viewers, setViewers] = useState<Viewer[]>([]);
    const getInitials = useInitials();

    // Joins presence-ticket.{id}.staff and also listens for internal notes on it
    const { channel } = useEchoPresence<ReplyPostedEvent>(
        `ticket.${ticketId}.staff`,
        '.reply.posted',
        (e) => onInternalNote(e.reply),
    );

    useEffect(() => {
        const presence = channel();

        if (presence === null) {
            return;
        }

        presence
            .here((members: Viewer[]) => setViewers(members))
            .joining((member: Viewer) =>
                setViewers((prev) =>
                    prev.some((v) => v.id === member.id)
                        ? prev
                        : [...prev, member],
                ),
            )
            .leaving((member: Viewer) =>
                setViewers((prev) => prev.filter((v) => v.id !== member.id)),
            );
    }, [channel]);

    const others = viewers.filter((v) => v.id !== currentUserId);

    if (others.length === 0) {
        return null;
    }

    const names = others.map((v) => v.name.split(' ')[0]).join(', ');

    return (
        <div className="flex items-center gap-2 text-sm text-muted-foreground">
            <div className="flex -space-x-2">
                {others.slice(0, 4).map((v) => (
                    <Avatar
                        key={v.id}
                        className="size-7 border-2 border-background"
                        title={v.name}
                    >
                        <AvatarImage src={v.avatar ?? undefined} alt={v.name} />
                        <AvatarFallback className="text-xs">
                            {getInitials(v.name)}
                        </AvatarFallback>
                    </Avatar>
                ))}
            </div>
            <span>
                {names} {others.length === 1 ? 'is' : 'are'} also viewing
            </span>
        </div>
    );
}
