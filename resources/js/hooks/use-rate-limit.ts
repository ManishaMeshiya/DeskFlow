import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';

/**
 * Listens for 429 responses, shows a toast, and returns how many seconds remain
 * before the user may try again (0 when not limited).
 */
export function useRateLimit(): number {
    const [secondsLeft, setSecondsLeft] = useState(0);

    // 1. Catch 429 responses
    useEffect(() => {
        return router.on('httpException', (event) => {
            const response = event.detail.response;

            if (response.status !== 429) {
                return; // let Inertia handle other errors normally
            }

            event.preventDefault(); // don't show Inertia's error modal

            const retryAfter = Number(response.headers['retry-after'] ?? 60);
            setSecondsLeft(retryAfter);
            toast.error(
                `You're going too fast. Please try again in ${retryAfter} seconds.`,
            );
        });
    }, []);

    // 2. Count down once per second
    useEffect(() => {
        if (secondsLeft <= 0) {
            return;
        }

        const timer = setTimeout(() => setSecondsLeft((s) => s - 1), 1000);
        return () => clearTimeout(timer);
    }, [secondsLeft]);

    return secondsLeft;
}
