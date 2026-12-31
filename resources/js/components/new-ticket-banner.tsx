import { useEcho } from '@laravel/echo-react';
import { router } from '@inertiajs/react';
import { useState } from 'react';
import { type TicketCreatedEvent } from '@/types';

export default function NewTicketsBanner({ companyId }: { companyId: number }) {
    const [count, setCount] = useState(0);

    useEcho<TicketCreatedEvent>(
        `company.${companyId}`,
        '.ticket.created',
        () => {
            setCount((c) => c + 1);
        },
    );

    if (count === 0) {
        return null;
    }

    function showNewTickets() {
        router.reload({
            only: ['tickets'],
            onSuccess: () => setCount(0),
        });
    }

    return (
        <button
            type="button"
            onClick={showNewTickets}
            className="w-full rounded-md border border-primary/30 bg-primary/5 py-2 text-sm font-medium text-primary hover:bg-primary/10"
        >
            {count} new {count === 1 ? 'ticket' : 'tickets'}, click to show
        </button>
    );
}
