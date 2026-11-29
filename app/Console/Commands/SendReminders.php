<?php

namespace App\Console\Commands;

use App\Models\AppSetting;
use App\Services\ReminderRunner;
use Illuminate\Console\Command;

/**
 * Runs hourly (routes/console.php). At the admin's chosen hour it emails:
 *  - survey reminders to people who have not answered yet (Bulk Upload page),
 *  - "please update your answers" reminders every 6 or 12 months (Settings page).
 * On hosting without cron, the web scheduler runs the same ReminderRunner.
 */
class SendReminders extends Command
{
    protected $signature = 'cite:send-reminders {--force : Ignore the on/off switches and the time of day}';

    protected $description = 'Email survey reminders and update reminders that are due';

    public function handle(ReminderRunner $reminders): int
    {
        $force = (bool) $this->option('force');

        // The scheduler runs this hourly; only act in the hour the admin picked.
        if (! $force && (int) now()->format('G') !== (int) AppSetting::value('reminder_hour', 8)) {
            return self::SUCCESS;
        }

        $result = $reminders->run($force);

        if ($result['survey'] !== null) {
            $this->info("Queued {$result['survey']} survey reminder(s).");
        }

        if ($result['update'] !== null) {
            $this->info("Queued {$result['update']} update reminder(s).");
        }

        return self::SUCCESS;
    }
}
