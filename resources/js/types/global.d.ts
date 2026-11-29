import type { Auth } from '@/types/auth';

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
            sidebarOpen: boolean;
            /** Set when a graduate is logged in with the alumni login. */
            alumni: {
                last_name: string | null;
                answered: boolean;
                unread_announcements: number;
            } | null;
            /** Hosting without cron: set for admins when the web scheduler is on. */
            webScheduler: { ping_seconds: number } | null;
            [key: string]: unknown;
        };
    }
}
