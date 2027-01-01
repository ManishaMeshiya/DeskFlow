import { router } from '@inertiajs/react';
import { Search, Ticket as TicketIcon } from 'lucide-react';
import { useEffect, useState } from 'react';
import TicketSearchController from '@/actions/App/Http/Controllers/TicketSearchController';
import { show } from '@/actions/App/Http/Controllers/TicketController';
import {
    Command,
    CommandEmpty,
    CommandGroup,
    CommandInput,
    CommandItem,
    CommandList,
} from '@/components/ui/command';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { useDebounce } from '@/hooks/use-debounce';
import { type TicketSearchResult } from '@/types';

const isMac =
    typeof navigator !== 'undefined' && /Mac/i.test(navigator.userAgent);

export default function CommandPalette() {
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const [results, setResults] = useState<TicketSearchResult[]>([]);
    const [resultsFor, setResultsFor] = useState('');

    const debounced = useDebounce(query, 250);
    const term = debounced.trim();
    const ready = term.length >= 2;
    const loading = ready && resultsFor !== term;

    // 1. Ctrl+K / Cmd+K toggles the palette from anywhere
    useEffect(() => {
        function onKeyDown(e: KeyboardEvent) {
            if (e.key.toLowerCase() === 'k' && (e.metaKey || e.ctrlKey)) {
                e.preventDefault();
                setOpen((o) => !o);
            }
        }

        document.addEventListener('keydown', onKeyDown);
        return () => document.removeEventListener('keydown', onKeyDown);
    }, []);

    // 2. Fetch results for the debounced term; cancel the previous request if a newer one starts
    useEffect(() => {
        if (!ready) return;

        const controller = new AbortController();
        const url = `${TicketSearchController().url}?q=${encodeURIComponent(term)}`;

        fetch(url, {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        })
            .then((response) => {
                if (!response.ok)
                    throw new Error(`Search failed (${response.status})`);
                return response.json() as Promise<{
                    data: TicketSearchResult[];
                }>;
            })
            .then((json) => {
                setResults(json.data);
                setResultsFor(term);
            })
            .catch((error: unknown) => {
                if (
                    error instanceof DOMException &&
                    error.name === 'AbortError'
                )
                    return;
                setResults([]);
                setResultsFor(term);
            });

        return () => controller.abort();
    }, [term, ready]);

    function handleOpenChange(next: boolean) {
        setOpen(next);
        if (!next) setQuery(''); // start clean next time
    }

    function openTicket(id: number) {
        handleOpenChange(false);
        router.visit(show(id).url);
    }

    const visible = ready ? results : [];

    return (
        <>
            <button
                type="button"
                onClick={() => setOpen(true)}
                className="flex h-9 items-center gap-2 rounded-md border px-3 text-sm text-muted-foreground hover:bg-accent"
            >
                <Search className="size-4" />
                <span className="hidden sm:inline">Search tickets…</span>
                <kbd className="hidden rounded border bg-muted px-1.5 font-mono text-[10px] sm:inline">
                    {isMac ? '⌘' : 'Ctrl'} K
                </kbd>
            </button>

            <Dialog open={open} onOpenChange={handleOpenChange}>
                <DialogContent className="overflow-hidden p-0 sm:max-w-xl">
                    <DialogTitle className="sr-only">
                        Search tickets
                    </DialogTitle>
                    <DialogDescription className="sr-only">
                        Type at least two characters to search by subject,
                        description or customer.
                    </DialogDescription>

                    <Command shouldFilter={false}>
                        <CommandInput
                            value={query}
                            onValueChange={setQuery}
                            placeholder="Search by subject, description, customer or number…"
                        />
                        <CommandList>
                            {!ready && (
                                <p className="p-4 text-sm text-muted-foreground">
                                    Type at least 2 characters.
                                </p>
                            )}

                            {ready && loading && visible.length === 0 && (
                                <p className="p-4 text-sm text-muted-foreground">
                                    Searching…
                                </p>
                            )}

                            {ready && !loading && (
                                <CommandEmpty>No tickets found.</CommandEmpty>
                            )}

                            {visible.length > 0 && (
                                <CommandGroup heading="Tickets">
                                    {visible.map((ticket) => (
                                        <CommandItem
                                            key={ticket.id}
                                            value={String(ticket.id)}
                                            onSelect={() =>
                                                openTicket(ticket.id)
                                            }
                                            className="flex items-start gap-3"
                                        >
                                            <TicketIcon className="mt-0.5 size-4 shrink-0" />
                                            <div className="min-w-0 flex-1">
                                                <p className="truncate text-sm font-medium">
                                                    {ticket.subject}
                                                </p>
                                                <p className="truncate text-xs text-muted-foreground">
                                                    {ticket.number}
                                                    {ticket.customer_name &&
                                                        ` · ${ticket.customer_name}`}
                                                    {` · ${ticket.status}`}
                                                </p>
                                            </div>
                                        </CommandItem>
                                    ))}
                                </CommandGroup>
                            )}
                        </CommandList>
                    </Command>
                </DialogContent>
            </Dialog>
        </>
    );
}
