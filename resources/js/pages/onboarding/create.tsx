import { Head, useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { store } from '@/actions/App/Http/Controllers/OnboardingController';

// Turns "Sole Mate!" into "sole-mate"
function slugify(value: string): string {
    return value
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

type OnboardingForm = {
    name: string;
    slug: string;
    logo: File | null;
};

export default function OnboardingCreate() {
    // ─── Form data (sent to Laravel) ─────────────────────────────
    const form = useForm<OnboardingForm>({
        name: '',
        slug: '',
        logo: null,
    });

    // ─── UI-only state (not sent to Laravel) ─────────────────────
    const [slugEdited, setSlugEdited] = useState(false);
    const [preview, setPreview] = useState<string | null>(null);

    // ─── Logo preview, with cleanup ──────────────────────────────
    useEffect(() => {
        if (!form.data.logo) {
            setPreview(null);
            return;
        }

        const url = URL.createObjectURL(form.data.logo);
        setPreview(url);

        return () => URL.revokeObjectURL(url);
    }, [form.data.logo]);

    // ─── Handlers ────────────────────────────────────────────────
    function changeName(value: string) {
        form.setData((previous) => ({
            ...previous,
            name: value,
            slug: slugEdited ? previous.slug : slugify(value),
        }));
    }

    function changeSlug(value: string) {
        setSlugEdited(true);
        form.setData('slug', slugify(value));
    }

    function submit(e: React.FormEvent) {
        e.preventDefault();
        form.post(store().url);
    }

    // ─── The page ────────────────────────────────────────────────
    return (
        <div className="mx-auto mt-16 max-w-md p-6">
            <Head title="Create your company" />

            <h1 className="mb-2 text-2xl font-semibold">Create your company</h1>
            <p className="mb-6 text-sm text-muted-foreground">
                Set up your support workspace. You can change these details
                later.
            </p>

            <form onSubmit={submit} className="space-y-5">
                {/* Company name */}
                <div>
                    <label
                        htmlFor="name"
                        className="mb-1 block text-sm font-medium"
                    >
                        Company name
                    </label>
                    <input
                        id="name"
                        value={form.data.name}
                        onChange={(e) => changeName(e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                        autoFocus
                    />
                    {form.errors.name && (
                        <p className="mt-1 text-sm text-red-600">
                            {form.errors.name}
                        </p>
                    )}
                </div>

                {/* Company URL (slug) */}
                <div>
                    <label
                        htmlFor="slug"
                        className="mb-1 block text-sm font-medium"
                    >
                        Company URL
                    </label>
                    <div className="flex items-center rounded-md border bg-background text-sm">
                        <span className="pl-3 text-muted-foreground">
                            deskflow.app/
                        </span>
                        <input
                            id="slug"
                            value={form.data.slug}
                            onChange={(e) => changeSlug(e.target.value)}
                            className="h-9 flex-1 bg-transparent pr-3 outline-none"
                        />
                    </div>
                    {form.errors.slug && (
                        <p className="mt-1 text-sm text-red-600">
                            {form.errors.slug}
                        </p>
                    )}
                </div>

                {/* Logo */}
                <div>
                    <label
                        htmlFor="logo"
                        className="mb-1 block text-sm font-medium"
                    >
                        Logo (optional)
                    </label>
                    <div className="flex items-center gap-3">
                        {preview && (
                            <img
                                src={preview}
                                alt="Logo preview"
                                className="size-12 rounded-md object-cover"
                            />
                        )}
                        <input
                            id="logo"
                            type="file"
                            accept="image/png,image/jpeg,image/webp"
                            onChange={(e) =>
                                form.setData(
                                    'logo',
                                    e.target.files?.[0] ?? null,
                                )
                            }
                            className="text-sm"
                        />
                    </div>
                    {form.errors.logo && (
                        <p className="mt-1 text-sm text-red-600">
                            {form.errors.logo}
                        </p>
                    )}
                    {form.progress && (
                        <p className="mt-1 text-xs text-muted-foreground">
                            Uploading… {form.progress.percentage}%
                        </p>
                    )}
                </div>

                {/* Submit */}
                <button
                    type="submit"
                    disabled={form.processing}
                    className="h-9 w-full rounded-md bg-primary text-sm text-primary-foreground disabled:opacity-50"
                >
                    {form.processing ? 'Creating…' : 'Create company'}
                </button>
            </form>
        </div>
    );
}
