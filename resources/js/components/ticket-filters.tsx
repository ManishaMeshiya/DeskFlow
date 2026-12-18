import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { index } from '@/actions/App/Http/Controllers/TicketController';
import { useDebounce } from '@/hooks/use-debounce';

export type TicketFilterValues = {
    status: string;
    priority: string;
    assignee: string;
    search: string;
};

type Props = {
    filters: TicketFilterValues;
    statuses: { value: string; label: string }[];
    agents: { id: number; name: string }[];
};

const selectClass = 'h-9 rounded-md border bg-background px-2 text-sm';

function clean(values: TicketFilterValues) {
    return Object.fromEntries(
        Object.entries(values).filter(([, value]) => value !== ''),
    );
}

export default function TicketFilters({ filters, statuses, agents }: Props) {
    const { status, priority, assignee } = filters;

    // Search has its own state, so typing feels instant
    const [search, setSearch] = useState(filters.search);
    const debouncedSearch = useDebounce(search, 300);

    // Visit the URL with the given filters
    function apply(values: TicketFilterValues) {
        router.get(index().url, clean(values), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }

    // When the user stops typing, search
    useEffect(() => {
        if (debouncedSearch === filters.search) {
            return;
        }

        apply({ status, priority, assignee, search: debouncedSearch });
    }, [debouncedSearch]);

    function clearAll() {
        setSearch('');
        apply({ status: '', priority: '', assignee: '', search: '' });
    }

    const hasFilters =
        status !== '' || priority !== '' || assignee !== '' || search !== '';

    return (
        <div className="mb-4 flex flex-wrap items-center gap-2">
            <input
                type="search"
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                placeholder="Search subject, number or customer…"
                className="h-9 w-64 rounded-md border bg-background px-3 text-sm"
                aria-label="Search tickets"
            />

            <select
                value={status}
                onChange={(e) =>
                    apply({
                        status: e.target.value,
                        priority,
                        assignee,
                        search,
                    })
                }
                className={selectClass}
                aria-label="Status"
            >
                <option value="">All statuses</option>
                {statuses.map((s) => (
                    <option key={s.value} value={s.value}>
                        {s.label}
                    </option>
                ))}
            </select>

            <select
                value={priority}
                onChange={(e) =>
                    apply({
                        status,
                        priority: e.target.value,
                        assignee,
                        search,
                    })
                }
                className={selectClass}
                aria-label="Priority"
            >
                <option value="">All priorities</option>
                <option value="high">High</option>
                <option value="medium">Medium</option>
                <option value="low">Low</option>
            </select>

            <select
                value={assignee}
                onChange={(e) =>
                    apply({
                        status,
                        priority,
                        assignee: e.target.value,
                        search,
                    })
                }
                className={selectClass}
                aria-label="Assignee"
            >
                <option value="">Anyone</option>
                <option value="me">Assigned to me</option>
                <option value="unassigned">Unassigned</option>
                {agents.map((agent) => (
                    <option key={agent.id} value={String(agent.id)}>
                        {agent.name}
                    </option>
                ))}
            </select>

            {hasFilters && (
                <button
                    type="button"
                    onClick={clearAll}
                    className="text-sm text-muted-foreground hover:underline"
                >
                    Clear filters
                </button>
            )}
        </div>
    );
}
