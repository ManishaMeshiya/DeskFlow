import { router, usePoll } from '@inertiajs/react';
import { useEffect } from 'react';
import { toast } from 'sonner';
import { Progress } from '@/components/ui/progress';

export type BulkCloseState = {
    total: number;
    processed: number;
    failed: number;
    progress: number;
    finished: boolean;
};

export default function BulkCloseProgress({
    state,
}: {
    state: BulkCloseState | null;
}) {
    const { start, stop } = usePoll(
        2000,
        { only: ['bulkClose'] },
        { autoStart: false },
    );

    useEffect(() => {
        if (state === null) {
            stop();
            return;
        }

        if (!state.finished) {
            start();
            return;
        }

        // Finished: stop polling, refresh the list once, and report the result
        stop();
        router.reload({ only: ['tickets'] });

        if (state.failed > 0) {
            toast.error(
                `${state.processed - state.failed} tickets closed, ${state.failed} failed.`,
            );
        } else {
            toast.success(`${state.total} tickets closed.`);
        }
    }, [state?.finished, state === null]);

    if (state === null) {
        return null;
    }

    return (
        <div className="mb-4 space-y-2 rounded-lg border p-3 text-sm">
            <div className="flex justify-between">
                <span>
                    {state.finished
                        ? 'Bulk close complete'
                        : 'Closing tickets…'}
                </span>
                <span className="text-muted-foreground">
                    {state.processed} / {state.total}
                    {state.failed > 0 && ` · ${state.failed} failed`}
                </span>
            </div>
            <Progress value={state.progress} />
        </div>
    );
}
