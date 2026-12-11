import {
    CircleDot,
    CirclePlus,
    MessageSquare,
    Paperclip,
    RefreshCw,
    Tag,
    UserCheck,
    type LucideIcon,
} from 'lucide-react';
import { type Activity, type ActivityEvent } from '@/types';

const icons: Record<ActivityEvent, LucideIcon> = {
    created: CirclePlus,
    status_changed: RefreshCw,
    assigned: UserCheck,
    replied: MessageSquare,
    tagged: Tag,
    attachment_added: Paperclip,
};

function describe(activity: Activity): string {
    switch (activity.event) {
        case 'status_changed':
            return `changed status from ${activity.properties?.from} to ${activity.properties?.to}`;
        default:
            return activity.description;
    }
}

type Props = {
    activities: Activity[];
};

export default function ActivityTimeline({ activities }: Props) {
    if (activities.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">No activity yet.</p>
        );
    }

    return (
        <ol className="space-y-4 border-l pl-6">
            {activities.map((activity) => {
                const Icon = icons[activity.event] ?? CircleDot;

                return (
                    <li key={activity.id} className="relative">
                        <span className="absolute -left-[33px] flex size-6 items-center justify-center rounded-full border bg-background">
                            <Icon className="size-3.5" />
                        </span>

                        <p className="text-sm">
                            <span className="font-medium">
                                {activity.causer
                                    ? activity.causer.name
                                    : 'System'}
                            </span>{' '}
                            {describe(activity)}
                        </p>

                        <time
                            className="text-xs text-muted-foreground"
                            dateTime={activity.created_at}
                        >
                            {new Date(activity.created_at).toLocaleString()}
                        </time>
                    </li>
                );
            })}
        </ol>
    );
}
