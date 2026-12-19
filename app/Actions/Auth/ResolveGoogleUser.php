<?php

namespace App\Actions\Auth;

use App\Exceptions\GoogleEmailNotVerifiedException;
use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Socialite\AbstractUser;
use Laravel\Socialite\Contracts\User as SocialiteUser;

class ResolveGoogleUser
{
    public function handle(SocialiteUser $googleUser): User
    {
        $googleId = (string) $googleUser->getId();
        $email = Str::lower((string) $googleUser->getEmail());

        // 1. Already linked: find by Google ID
        $user = User::where('google_id', $googleId)->first();

        if ($user) {
            $user->avatar = $googleUser->getAvatar();
            $user->save();

            return $user;
        }

        // From here on we rely on the email, so Google must have verified it
        if (! $this->emailIsVerified($googleUser)) {
            throw new GoogleEmailNotVerifiedException;
        }

        // 2. Existing account with the same email: link it
        $user = User::where('email', $email)->first();

        if ($user) {
            if ($user->email_verified_at === null) {
                // The password was set by someone who never proved they own this email.
                // Remove it, so only the real owner (who just proved it via Google) gets in.
                $user->password = null;
                $user->email_verified_at = now();
            }

            $user->google_id = $googleId;
            $user->avatar ??= $googleUser->getAvatar();
            $user->save();

            return $user;
        }

        // 3. New person: create an account
        $user = new User([
            'name' => $googleUser->getName() ?: Str::before($email, '@'),
            'email' => $email,
        ]);
        $user->google_id = $googleId;
        $user->avatar = $googleUser->getAvatar();
        $user->email_verified_at = now();   // Google verified it
        $user->save();

        return $user;
    }

    /**
     * The verification flag is only in the provider's raw response, which the Socialite contract doesn't expose.
     * Any user object without it is treated as unverified.
     */
    private function emailIsVerified(SocialiteUser $googleUser): bool
    {
        if (! $googleUser instanceof AbstractUser) {
            return false;
        }

        $raw = $googleUser->getRaw();

        return (bool) ($raw['email_verified'] ?? $raw['verified_email'] ?? false);
    }
}
