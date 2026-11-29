import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';

/** Laravel's XSRF-TOKEN cookie, sent back as a header for POST requests. */
function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}

/**
 * Hosting without cron (CITE_WEB_SCHEDULER=true): while an admin has the panel
 * open, quietly ask the server every minute to run scheduled tasks that are
 * due (reminders, scheduled announcements, queued emails). Visitors then
 * almost never have to. Does nothing when the web scheduler is off.
 */
export function useWebSchedulerPing() {
    const { webScheduler } = usePage().props;
    const seconds = webScheduler?.ping_seconds ?? 0;

    useEffect(() => {
        if (seconds <= 0) {
            return;
        }

        const ping = () => {
            fetch('/admin/web-scheduler/tick', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-XSRF-TOKEN': xsrfToken(),
                },
            }).catch(() => {
                // Offline or logged out: try again on the next ping.
            });
        };

        ping();
        const timer = window.setInterval(ping, seconds * 1000);

        return () => window.clearInterval(timer);
    }, [seconds]);
}
