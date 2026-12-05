import { cn } from '@/lib/utils';
import { type TicketStatus } from '@/types';

type Props = {
    status: TicketStatus;
};

const statusClasses: Record<Props['status'], string> = {
    open: 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
    pending:
        'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
    resolved:
        'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300',
    closed: 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
};

export default function StatusBadge({ status }: Props) {
    return (
        <span
            className={cn(
                'rounded-full px-2 py-0.5 text-xs font-medium capitalize',
                statusClasses[status],
            )}
        >
            {status}
        </span>
    );
}
