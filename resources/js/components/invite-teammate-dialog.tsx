import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import { store } from '@/actions/App/Http/Controllers/TeamInvitationController';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

export default function InviteTeammateDialog() {
    const [open, setOpen] = useState(false);

    const form = useForm({
        email: '',
        role: 'agent',
    });

    function submit(e: React.FormEvent) {
        e.preventDefault();

        form.post(store().url, {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                setOpen(false);
            },
        });
    }

    function changeOpen(isOpen: boolean) {
        setOpen(isOpen);

        if (!isOpen) {
            form.reset();
            form.clearErrors();
        }
    }

    return (
        <Dialog open={open} onOpenChange={changeOpen}>
            <DialogTrigger asChild>
                <Button>Invite teammate</Button>
            </DialogTrigger>

            <DialogContent>
                <form onSubmit={submit} className="space-y-4">
                    <DialogHeader>
                        <DialogTitle>Invite a teammate</DialogTitle>
                        <DialogDescription>
                            They'll get an email with a link to join. The link
                            expires in 48 hours.
                        </DialogDescription>
                    </DialogHeader>

                    <div className="space-y-1">
                        <Label htmlFor="invite-email">Email</Label>
                        <Input
                            id="invite-email"
                            type="email"
                            value={form.data.email}
                            onChange={(e) =>
                                form.setData('email', e.target.value)
                            }
                            autoFocus
                        />
                        {form.errors.email && (
                            <p className="text-sm text-red-600">
                                {form.errors.email}
                            </p>
                        )}
                    </div>

                    <div className="space-y-1">
                        <Label htmlFor="invite-role">Role</Label>
                        <Select
                            value={form.data.role}
                            onValueChange={(value) =>
                                form.setData('role', value)
                            }
                        >
                            <SelectTrigger id="invite-role">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="agent">
                                    Agent: handles tickets
                                </SelectItem>
                                <SelectItem value="owner">
                                    Owner: full access, including billing
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        {form.errors.role && (
                            <p className="text-sm text-red-600">
                                {form.errors.role}
                            </p>
                        )}
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => changeOpen(false)}
                        >
                            Cancel
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing ? 'Sending…' : 'Send invitation'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
