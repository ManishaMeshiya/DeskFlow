import { router, usePage } from '@inertiajs/react';
import { Bell } from 'lucide-react';
import {
    read,
    readAll,
} from '@/actions/App/Http/Controllers/NotificationController';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';
import { type NotificationItem } from '@/types';
import { useEcho } from '@laravel/echo-react';

function timeAgo(iso: string): string {
    const seconds = Math.floor((Date.now() - new Date(iso).getTime()) / 1000);

    if (seconds < 60) return 'just now';
    if (seconds < 3600) return `${Math.floor(seconds / 60)} min ago`;
    if (seconds < 86400) return `${Math.floor(seconds / 3600)} h ago`;
    return `${Math.floor(seconds / 86400)} d ago`;
}

export default function NotificationBell() {
    const { auth, notifications } = usePage().props;

    useEcho(
        `App.Models.User.${auth.user?.id}`,
        '.Illuminate\\Notifications\\Events\\BroadcastNotificationCreated',
        () => router.reload({ only: ['notifications'] }),
    );
    if (notifications === null) {
        return null;
    }

    const { unread_count: unreadCount, items } = notifications;

    function handleOpenChange(open: boolean) {
        if (open) {
            router.reload({ only: ['notifications'] }); // fetch the latest when opened
        }
    }

    function openNotification(item: NotificationItem) {
        router.post(read(item.id).url); // marks read, then the server redirects to the ticket
    }

    function markAllRead() {
        router.post(
            readAll().url,
            {},
            { preserveScroll: true, only: ['notifications'] },
        );
    }

    return (
        <DropdownMenu onOpenChange={handleOpenChange}>
            <DropdownMenuTrigger
                className="relative rounded-md p-2 hover:bg-accent"
                aria-label={`Notifications${unreadCount > 0 ? `, ${unreadCount} unread` : ''}`}
            >
                <Bell className="size-5" />
                {unreadCount > 0 && (
                    <span className="absolute -top-0.5 -right-0.5 flex min-w-4 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-semibold text-white">
                        {unreadCount > 9 ? '9+' : unreadCount}
                    </span>
                )}
            </DropdownMenuTrigger>

            <DropdownMenuContent align="end" className="w-80">
                <div className="flex items-center justify-between">
                    <DropdownMenuLabel>Notifications</DropdownMenuLabel>
                    {unreadCount > 0 && (
                        <button
                            type="button"
                            onClick={markAllRead}
                            className="px-2 text-xs text-muted-foreground hover:underline"
                        >
                            Mark all as read
                        </button>
                    )}
                </div>
                <DropdownMenuSeparator />

                {items.length === 0 ? (
                    <p className="p-3 text-sm text-muted-foreground">
                        You're all caught up.
                    </p>
                ) : (
                    items.map((item) => (
                        <DropdownMenuItem
                            key={item.id}
                            onSelect={() => openNotification(item)}
                            className="flex cursor-pointer flex-col items-start gap-0.5"
                        >
                            <span
                                className={cn(
                                    'text-sm',
                                    !item.read && 'font-semibold',
                                )}
                            >
                                {!item.read && (
                                    <span className="mr-1.5 inline-block size-2 rounded-full bg-primary" />
                                )}
                                {item.message}
                            </span>
                            <span className="text-xs text-muted-foreground">
                                {timeAgo(item.created_at)}
                            </span>
                        </DropdownMenuItem>
                    ))
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
