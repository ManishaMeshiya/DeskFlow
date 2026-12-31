import type { Auth } from '@/types/auth';
import type { NotificationsData } from '@/types/notification';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            notifications: NotificationsData | null;
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
