import { cn } from '@/lib/utils';

type Props = {
    label: string;
    value: number | string;
    highlight?: boolean;
};

export default function StatCard({ label, value, highlight = false }: Props) {
    return (
        <div
            className={cn(
                'rounded-xl border p-4',
                highlight &&
                    'border-amber-300 bg-amber-50 dark:border-amber-800 dark:bg-amber-950',
            )}
        >
            <p className="text-sm text-muted-foreground">{label}</p>
            <p className="mt-1 text-3xl font-semibold tabular-nums">{value}</p>
        </div>
    );
}
