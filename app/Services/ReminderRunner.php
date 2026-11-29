<?php

namespace App\Services;

use App\Models\AppSetting;

/**
 * Queues the survey reminders and "please update your answers" reminders that
 * are due, following the on/off switches on the admin Settings page. Used by
 * `cite:send-reminders` (cron) and by the web scheduler (hosting without cron).
 */
class ReminderRunner
{
    public function __construct(
        private readonly InvitationService $invitations,
        private readonly UpdateReminderService $updates,
    ) {}

    /** At least one of the two automatic reminders is turned on. */
    public static function anyEnabled(): bool
    {
        return AppSetting::flag('reminder_enabled', false) || AppSetting::flag('update_reminder_enabled', false);
    }

    /**
     * @return array{survey: int|null, update: int|null} How many were queued (null = turned off).
     */
    public function run(bool $force = false): array
    {
        $survey = $force || AppSetting::flag('reminder_enabled', false)
            ? $this->invitations->queueMany($this->invitations->dueForReminder(), reminder: true)
            : null;

        $update = $force || AppSetting::flag('update_reminder_enabled', false)
            ? $this->updates->queueDue()
            : null;

        return ['survey' => $survey, 'update' => $update];
    }
}
