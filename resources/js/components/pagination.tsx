import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { cn } from '@/lib/utils';
import { type PaginationLink } from '@/types';

type Props = {
    links: PaginationLink[];
    from: number | null;
    to: number | null;
    total: number;
};

function renderLabel(label: string, index: number, lastIndex: number) {
    if (index === 0) {
        return <ChevronLeft className="size-4" aria-label="Previous page" />;
    }

    if (index === lastIndex) {
        return <ChevronRight className="size-4" aria-label="Next page" />;
    }

    return label;
}

export default function Pagination({ links, from, to, total }: Props) {
    if (links.length <= 3) {
        return null;
    }

    const lastIndex = links.length - 1;

    return (
        <nav
            className="mt-6 flex items-center justify-between"
            aria-label="Pagination"
        >
            <p className="text-sm text-muted-foreground">
                Showing {from}–{to} of {total}
            </p>

            <div className="flex gap-1">
                {links.map((link, index) => {
                    const classes = cn(
                        'flex h-9 min-w-9 items-center justify-center rounded-md border px-3 text-sm',
                        link.active &&
                            'border-primary bg-primary text-primary-foreground',
                        !link.url && 'pointer-events-none opacity-50',
                    );

                    if (!link.url) {
                        return (
                            <span
                                key={`${link.label}-${index}`}
                                className={classes}
                            >
                                {renderLabel(link.label, index, lastIndex)}
                            </span>
                        );
                    }

                    return (
                        <Link
                            key={`${link.label}-${index}`}
                            href={link.url}
                            preserveScroll
                            preserveState
                            className={classes}
                            aria-current={link.active ? 'page' : undefined}
                        >
                            {renderLabel(link.label, index, lastIndex)}
                        </Link>
                    );
                })}
            </div>
        </nav>
    );
}
