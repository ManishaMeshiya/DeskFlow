import { Head, Link } from '@inertiajs/react';
import { index as teamIndex } from '@/actions/App/Http/Controllers/TeamController';
import {
    destroy,
    resend,
} from '@/actions/App/Http/Controllers/TeamInvitationController';
import InviteTeammateDialog from '@/components/invite-teammate-dialog';

type Member = {
    id: number;
    name: string;
    email: string;
    role: 'owner' | 'agent';
};
type PendingInvitation = {
    id: number;
    email: string;
    role: 'owner' | 'agent';
    expires_at: string;
};

type Props = {
    members: Member[];
    invitations: PendingInvitation[];
    canInvite: boolean;
};

export default function TeamIndex({ members, invitations, canInvite }: Props) {
    return (
        <>
            <Head title="Team" />

            <div className="space-y-8 p-4">
                <div className="flex items-center justify-between">
                    <h1 className="text-2xl font-semibold">Team</h1>
                    {canInvite && <InviteTeammateDialog />}
                </div>

                <section>
                    <h2 className="mb-2 font-medium">Members</h2>
                    <ul className="divide-y rounded-lg border">
                        {members.map((member) => (
                            <li
                                key={member.id}
                                className="flex items-center justify-between p-3 text-sm"
                            >
                                <div>
                                    <p className="font-medium">{member.name}</p>
                                    <p className="text-muted-foreground">
                                        {member.email}
                                    </p>
                                </div>
                                <span className="text-muted-foreground capitalize">
                                    {member.role}
                                </span>
                            </li>
                        ))}
                    </ul>
                </section>

                {canInvite && invitations.length > 0 && (
                    <section>
                        <h2 className="mb-2 font-medium">
                            Pending invitations
                        </h2>
                        <ul className="divide-y rounded-lg border">
                            {invitations.map((invitation) => (
                                <li
                                    key={invitation.id}
                                    className="flex items-center justify-between p-3 text-sm"
                                >
                                    <div>
                                        <p className="font-medium">
                                            {invitation.email}
                                        </p>
                                        <p className="text-muted-foreground">
                                            {invitation.role} · expires{' '}
                                            {new Date(
                                                invitation.expires_at,
                                            ).toLocaleString()}
                                        </p>
                                    </div>
                                    <Link
                                        href={destroy(invitation.id)}
                                        method="delete"
                                        as="button"
                                        preserveScroll
                                        className="text-sm text-red-600 hover:underline"
                                    >
                                        Cancel
                                    </Link>
                                    <Link
                                        href={resend(invitation.id)}
                                        method="post"
                                        as="button"
                                        preserveScroll
                                        className="text-sm hover:underline"
                                    >
                                        Resend
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </section>
                )}
            </div>
        </>
    );
}

TeamIndex.layout = {
    breadcrumbs: [
        {
            title: 'Team',
            href: teamIndex(),
        },
    ],
};
