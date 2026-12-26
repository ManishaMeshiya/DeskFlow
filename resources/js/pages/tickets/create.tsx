import { Head, useForm } from '@inertiajs/react';
import { store } from '@/actions/App/Http/Controllers/TicketController';
import { useRateLimit } from '@/hooks/use-rate-limit';

export default function TicketsCreate() {
    const secondsLeft = useRateLimit();
    const form = useForm<{
        subject: string;
        body: string;
        attachment: File | null;
    }>({
        subject: '',
        body: '',
        attachment: null,
    });

    function submit(e: React.FormEvent) {
        e.preventDefault();
        form.post(store().url);
    }

    const isLimited = secondsLeft > 0;

    return (
        <>
            <Head title="New ticket" />
            <div className="p-4">
                <h1 className="text-2xl font-semibold">New ticket</h1>

                <form onSubmit={submit} className="space-y-4">
                    <div>
                        <label
                            htmlFor="subject"
                            className="mb-1 block text-sm font-medium"
                        >
                            Subject
                        </label>
                        <input
                            id="subject"
                            value={form.data.subject}
                            onChange={(e) =>
                                form.setData('subject', e.target.value)
                            }
                            className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                        />
                        {form.errors.subject && (
                            <p className="mt-1 text-sm text-red-600">
                                {form.errors.subject}
                            </p>
                        )}
                    </div>

                    <div>
                        <label
                            htmlFor="body"
                            className="mb-1 block text-sm font-medium"
                        >
                            Describe your problem
                        </label>
                        <textarea
                            id="body"
                            rows={6}
                            value={form.data.body}
                            onChange={(e) =>
                                form.setData('body', e.target.value)
                            }
                            className="w-full rounded-md border bg-background px-3 py-2 text-sm"
                        />
                        {form.errors.body && (
                            <p className="mt-1 text-sm text-red-600">
                                {form.errors.body}
                            </p>
                        )}
                    </div>
                    <div>
                        <label
                            htmlFor="attachment"
                            className="mb-1 block text-sm font-medium"
                        >
                            Attachment (optional)
                        </label>
                        <input
                            id="attachment"
                            type="file"
                            accept="image/png,image/jpeg,image/webp,application/pdf"
                            onChange={(e) =>
                                form.setData(
                                    'attachment',
                                    e.target.files?.[0] ?? null,
                                )
                            }
                            className="text-sm"
                        />
                        {form.errors.attachment && (
                            <p className="mt-1 text-sm text-red-600">
                                {form.errors.attachment}
                            </p>
                        )}
                    </div>

                    <button
                        type="submit"
                        disabled={form.processing || isLimited}
                        className="h-9 rounded-md bg-primary px-4 text-sm text-primary-foreground disabled:opacity-50"
                    >
                        {isLimited
                            ? `Try again in ${secondsLeft}s`
                            : form.processing
                              ? 'Submitting…'
                              : 'Submit ticket'}
                    </button>
                </form>
            </div>
        </>
    );
}
