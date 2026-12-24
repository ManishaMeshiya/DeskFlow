import { redirect } from '@/actions/App/Http/Controllers/Auth/GoogleAuthController';

export default function GoogleSignInButton() {
    return (
        <a
            href={redirect().url}
            className="flex h-10 w-full items-center justify-center gap-2 rounded-md border bg-background text-sm font-medium hover:bg-accent"
        >
            Continue with Google
        </a>
    );
}
