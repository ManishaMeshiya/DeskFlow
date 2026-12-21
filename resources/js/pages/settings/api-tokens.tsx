import { Head, Link, useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import {
    destroy,
    store,
} from '@/actions/App/Http/Controllers/Settings/ApiTokenController';

type Token = {
    id: number;
    name: string;
    abilities: string[];
    last_used_at: string | null;
    expires_at: string | null;
    created_at: string;
};

type Props = {
    tokens: Token[];
    availableAbilities: string[];
    newToken: string | null;
};

function NewTokenBanner({ token }: { token: string }) {
    const [copied, setCopied] = useState(false);
    const [error, setError] = useState(false);

    useEffect(() => {
        if (!copied) {
            return;
        }

        const timer = setTimeout(() => setCopied(false), 2000);
        return () => clearTimeout(timer);
    }, [copied]);

    async function copy() {
        try {
            await navigator.clipboard.writeText(token);
            setCopied(true);
            setError(false);
        } catch {
            setError(true);
        }
    }

    return (
        <div className="rounded-lg border border-green-300 bg-green-50 p-4 dark:bg-green-950/30">
            <p className="font-medium">Your new API token</p>
            <p className="mb-3 text-sm text-muted-foreground">
                Copy it now. For security, it won't be shown again.
            </p>

            <div className="flex gap-2">
                <code className="flex-1 overflow-x-auto rounded-md border bg-background px-3 py-2 text-sm">
                    {token}
                </code>
                <button
                    type="button"
                    onClick={copy}
                    className="h-9 rounded-md border bg-background px-3 text-sm hover:bg-accent"
                >
                    {copied ? 'Copied!' : 'Copy'}
                </button>
            </div>

            {error && (
                <p className="mt-2 text-sm text-red-600">
                    Couldn't copy automatically. Select the token and copy it
                    manually.
                </p>
            )}
        </div>
    );
}

export default function ApiTokens({
    tokens,
    availableAbilities,
    newToken,
}: Props) {
    const form = useForm<{ name: string; abilities: string[] }>({
        name: '',
        abilities: ['tickets:write'],
    });

    function toggleAbility(ability: string) {
        form.setData(
            'abilities',
            form.data.abilities.includes(ability)
                ? form.data.abilities.filter((a) => a !== ability)
                : [...form.data.abilities, ability],
        );
    }

    function submit(e: React.FormEvent) {
        e.preventDefault();
        form.post(store().url, {
            preserveScroll: true,
            onSuccess: () => form.reset('name'),
        });
    }

    return (
        <div className="space-y-8">
            <Head title="API tokens" />

            {newToken && <NewTokenBanner token={newToken} />}

            <section>
                <h2 className="mb-1 text-lg font-semibold">Create a token</h2>
                <p className="mb-4 text-sm text-muted-foreground">
                    Tokens let other software use the DeskFlow API on behalf of
                    your company.
                </p>

                <form onSubmit={submit} className="space-y-4">
                    <div>
                        <label
                            htmlFor="token-name"
                            className="mb-1 block text-sm font-medium"
                        >
                            Name
                        </label>
                        <input
                            id="token-name"
                            value={form.data.name}
                            onChange={(e) =>
                                form.setData('name', e.target.value)
                            }
                            placeholder="e.g. Website contact form"
                            className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                        />
                        {form.errors.name && (
                            <p className="mt-1 text-sm text-red-600">
                                {form.errors.name}
                            </p>
                        )}
                    </div>

                    <fieldset>
                        <legend className="mb-1 text-sm font-medium">
                            Permissions
                        </legend>
                        {availableAbilities.map((ability) => (
                            <label
                                key={ability}
                                className="flex items-center gap-2 text-sm"
                            >
                                <input
                                    type="checkbox"
                                    checked={form.data.abilities.includes(
                                        ability,
                                    )}
                                    onChange={() => toggleAbility(ability)}
                                />
                                {ability}
                            </label>
                        ))}
                        {form.errors.abilities && (
                            <p className="mt-1 text-sm text-red-600">
                                {form.errors.abilities}
                            </p>
                        )}
                    </fieldset>

                    <button
                        type="submit"
                        disabled={form.processing}
                        className="h-9 rounded-md bg-primary px-4 text-sm text-primary-foreground disabled:opacity-50"
                    >
                        Create token
                    </button>
                </form>
            </section>

            <section>
                <h2 className="mb-2 text-lg font-semibold">Your tokens</h2>

                {tokens.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No tokens yet.
                    </p>
                ) : (
                    <ul className="divide-y rounded-lg border">
                        {tokens.map((token) => (
                            <li
                                key={token.id}
                                className="flex items-center justify-between p-3 text-sm"
                            >
                                <div>
                                    <p className="font-medium">{token.name}</p>
                                    <p className="text-muted-foreground">
                                        {token.abilities.join(', ')} · last used{' '}
                                        {token.last_used_at
                                            ? new Date(
                                                  token.last_used_at,
                                              ).toLocaleString()
                                            : 'never'}
                                    </p>
                                </div>
                                <Link
                                    href={destroy(token.id)}
                                    method="delete"
                                    as="button"
                                    preserveScroll
                                    className="text-red-600 hover:underline"
                                >
                                    Revoke
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </section>
        </div>
    );
}
