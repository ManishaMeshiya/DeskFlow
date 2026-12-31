import type { BroadcastDriver, Broadcaster } from 'laravel-echo';
import { useCallback, useEffect, useRef, useState } from 'react';

/** useEcho's channel getter for a private channel: null until it has subscribed. */
type ChannelGetter = () => Broadcaster[BroadcastDriver]['private'] | null;
type TypingPayload = { id: number; name: string };

const SEND_EVERY_MS = 2000;
const HIDE_AFTER_MS = 3000;

export function useTypingIndicator(
    channel: ChannelGetter,
    me: { id: number; name: string },
) {
    const [typingName, setTypingName] = useState<string | null>(null);
    const lastSentAt = useRef(0);
    const hideTimer = useRef<ReturnType<typeof setTimeout> | null>(null);

    // Receive: show the name, hide it after a short silence
    useEffect(() => {
        const onTyping = (data: TypingPayload) => {
            if (data.id === me.id) return; // ignore our own other tabs

            setTypingName(data.name);

            if (hideTimer.current) clearTimeout(hideTimer.current);
            hideTimer.current = setTimeout(
                () => setTypingName(null),
                HIDE_AFTER_MS,
            );
        };

        const ch = channel();

        if (ch === null) {
            return;
        }

        ch.listenForWhisper('typing', onTyping);

        return () => {
            ch.stopListeningForWhisper('typing', onTyping);
            if (hideTimer.current) clearTimeout(hideTimer.current);
        };
    }, [channel, me.id]);

    // Send: at most once every 2 seconds
    const notifyTyping = useCallback(() => {
        const now = Date.now();
        if (now - lastSentAt.current < SEND_EVERY_MS) return;

        const ch = channel();
        if (ch === null) return;

        lastSentAt.current = now;
        ch.whisper('typing', { id: me.id, name: me.name });
    }, [channel, me.id, me.name]);

    return { typingName, notifyTyping };
}
