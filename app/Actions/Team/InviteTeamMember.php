<?php

namespace App\Actions\Team;

use App\Enums\UserRole;
use App\Models\Invitation;
use App\Models\User;
use App\Notifications\TeamInvitation;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class InviteTeamMember
{
    public function handle(User $owner, string $email, UserRole $role): Invitation
    {
        $email = Str::lower(trim($email));

        // Replace any earlier pending invitation for the same email
        $owner->company->invitations()->pending()->where('email', $email)->delete();

        $invitation = new Invitation(['email' => $email, 'role' => $role]);
        $invitation->company_id = $owner->company_id;
        $invitation->invited_by = $owner->id;
        $invitation->expires_at = now()->addHours(48);
        $invitation->save();

        $url = URL::temporarySignedRoute(
            'invitations.show',
            $invitation->expires_at,
            ['invitation' => $invitation->id],
        );

        Notification::route('mail', $email)->notify(new TeamInvitation($invitation, $url));

        return $invitation;
    }
}
