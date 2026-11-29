<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Web scheduler (for hosting without cron, like InfinityFree)
    |--------------------------------------------------------------------------
    |
    | Free hosting has no cron jobs and no background workers, so scheduled
    | emails cannot run on a timer. When this is on, the scheduled tasks
    | (reminders, scheduled announcements, queued emails) run when someone uses
    | the site after they are due:
    |  - while an admin has the panel open, a quiet background ping runs them;
    |  - otherwise any visitor's page view runs them once they are overdue.
    | Urgent single emails (login codes, one Resend) are sent right away.
    |
    | Keep it OFF on a server with cron + `php artisan queue:work`.
    |
    */

    'web_scheduler' => [
        'enabled' => (bool) env('CITE_WEB_SCHEDULER', false),

        // Most seconds one run may spend sending queued emails (stay well under
        // the host's PHP time limit; InfinityFree's is about 60 seconds).
        'batch_seconds' => (int) env('CITE_WEB_SCHEDULER_BATCH_SECONDS', 15),

        // Visitors only run due tasks after they have waited this long, so an
        // online admin's background ping normally does the work instead.
        'visitor_grace_minutes' => (int) env('CITE_WEB_SCHEDULER_VISITOR_GRACE', 10),

        // How often the admin panel pings while it is open.
        'ping_seconds' => (int) env('CITE_WEB_SCHEDULER_PING_SECONDS', 60),
    ],

];
