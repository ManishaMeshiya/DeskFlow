import { Head } from '@inertiajs/react';

export default function InvalidInvitation() {
    return (
        <div className="mx-auto mt-16 max-w-md p-6 text-center">
            <Head title="Invitation unavailable" />
            <h1 className="text-xl font-semibold">
                This invitation is no longer valid
            </h1>
            <p className="mt-2 text-sm text-muted-foreground">
                It may have expired, been used, or been cancelled. Ask your team
                owner to send a new one.
            </p>
        </div>
    );
}
