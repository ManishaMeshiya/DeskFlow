import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

/**
 * true while an Inertia visit is in progress, but only after `delay` ms,
 * so fast requests don't cause a flicker.
 */
export function useInertiaLoading(delay = 200): boolean {
    const [loading, setLoading] = useState(false);

    useEffect(() => {
        let timer: ReturnType<typeof setTimeout> | undefined;

        const removeStart = router.on('start', () => {
            timer = setTimeout(() => setLoading(true), delay);
        });

        const removeFinish = router.on('finish', () => {
            clearTimeout(timer);
            setLoading(false);
        });

        return () => {
            clearTimeout(timer);
            removeStart();
            removeFinish();
        };
    }, [delay]);

    return loading;
}
