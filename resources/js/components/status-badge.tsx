import { cn } from "@/lib/utils";

type Props = {
  status: 'open' | 'closed';
};

const statusClasses : Record< Props['status'], string> = {
    open: 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
    closed: 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
};

export default function StatusBadge({ status }: Props) {

        return (
        <span className={cn('rounded-full px-2 py-0.5 text-xs font-medium capitalize', statusClasses[status])}>
            {status}
        </span>
            
        );
    }