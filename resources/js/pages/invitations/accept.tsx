import { Head, useForm } from '@inertiajs/react';

type Props = {
    invitation: { email: string; role: string; company: string };
    acceptUrl: string;
    hasAccount: boolean;
    loggedInAsInvitee: boolean;
};

export default function AcceptInvitation({
    invitation,
    acceptUrl,
    hasAccount,
    loggedInAsInvitee,
}: Props) {
    const form = useForm({ name: '', password: '', password_confirmation: '' });

    function submit(e: React.FormEvent) {
        e.preventDefault();
        form.post(acceptUrl);
    }

    return (
        <div className="mx-auto mt-16 max-w-md space-y-6 p-6">
            <Head title={`Join ${invitation.company}`} />

            <div>
                <h1 className="text-2xl font-semibold">
                    Join {invitation.company}
                </h1>
                <p className="text-sm text-muted-foreground">
                    You've been invited as an <strong>{invitation.role}</strong>{' '}
                    ({invitation.email}).
                </p>
            </div>

            {hasAccount && !loggedInAsInvitee ? (
                <p className="text-sm">
                    You already have a DeskFlow account.{' '}
                    <a href="/login" className="underline">
                        Log in
                    </a>{' '}
                    with {invitation.email}, then open this link again.
                </p>
            ) : (
                <form onSubmit={submit} className="space-y-4">
                    {!loggedInAsInvitee && (
                        <>
                            <div>
                                <label
                                    htmlFor="name"
                                    className="mb-1 block text-sm font-medium"
                                >
                                    Your name
                                </label>
                                <input
                                    id="name"
                                    value={form.data.name}
                                    onChange={(e) =>
                                        form.setData('name', e.target.value)
                                    }
                                    className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                                />
                                {form.errors.name && (
                                    <p className="mt-1 text-sm text-red-600">
                                        {form.errors.name}
                                    </p>
                                )}
                            </div>
                            <div>
                                <label
                                    htmlFor="password"
                                    className="mb-1 block text-sm font-medium"
                                >
                                    Password
                                </label>
                                <input
                                    id="password"
                                    type="password"
                                    value={form.data.password}
                                    onChange={(e) =>
                                        form.setData('password', e.target.value)
                                    }
                                    className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                                />
                                {form.errors.password && (
                                    <p className="mt-1 text-sm text-red-600">
                                        {form.errors.password}
                                    </p>
                                )}
                            </div>
                            <div>
                                <label
                                    htmlFor="password_confirmation"
                                    className="mb-1 block text-sm font-medium"
                                >
                                    Confirm password
                                </label>
                                <input
                                    id="password_confirmation"
                                    type="password"
                                    value={form.data.password_confirmation}
                                    onChange={(e) =>
                                        form.setData(
                                            'password_confirmation',
                                            e.target.value,
                                        )
                                    }
                                    className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                                />
                            </div>
                        </>
                    )}

                    <button
                        type="submit"
                        disabled={form.processing}
                        className="h-9 w-full rounded-md bg-primary text-sm text-primary-foreground disabled:opacity-50"
                    >
                        {form.processing
                            ? 'Joining…'
                            : `Join ${invitation.company}`}
                    </button>
                </form>
            )}
        </div>
    );
}
