import { router, usePage } from '@inertiajs/react';
import { startTransition, useOptimistic } from 'react';
import { toast } from 'sonner';
import { claim } from '@/actions/App/Http/Controllers/TicketController';

type Props = {
    ticketId: number;
    assigneeName: string | null; // the real value, from the server
};

export default function ClaimTicketButton({ ticketId, assigneeName }: Props) {
    const { auth } = usePage().props;
    const [optimisticAssignee, setOptimisticAssignee] =
        useOptimistic(assigneeName);

    function handleClaim() {
        startTransition(async () => {
            // 1. Show "Claimed by you" immediately
            setOptimisticAssignee(auth.user?.name ?? 'You');

            // 2. Ask the server, and wait until the visit finishes
            await new Promise<void>((resolve) => {
                router.post(
                    claim(ticketId).url,
                    {},
                    {
                        preserveScroll: true,
                        onError: (errors) =>
                            toast.error(
                                errors.claim ?? 'Could not claim this ticket.',
                            ),
                        onFinish: () => resolve(),
                    },
                );
            });

            // 3. Transition ends → React shows the real assignee from the new props.
            //    Success: it's you. Refused: it's back to the previous value (rollback).
        });
    }

    if (optimisticAssignee !== null) {
        return (
            <span className="inline-flex h-9 items-center rounded-md border px-3 text-sm text-muted-foreground">
                Claimed by {optimisticAssignee}
            </span>
        );
    }

    return (
        <button
            type="button"
            onClick={handleClaim}
            className="h-9 rounded-md bg-primary px-3 text-sm text-primary-foreground"
        >
            Claim
        </button>
    );
}
