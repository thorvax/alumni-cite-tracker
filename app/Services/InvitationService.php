<?php

namespace App\Services;

use App\Jobs\SendSurveyInvitation;
use App\Models\AppSetting;
use App\Models\Graduate;
use App\Support\WebScheduler;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class InvitationService
{
    /** Seconds between emails, so a large batch does not hit the mail provider's limits. */
    public const STAGGER_SECONDS = 2;

    /**
     * Delay of the Nth email in a batch. Without cron (web scheduler) there is
     * no delay: the scheduler already sends small batches a few at a time.
     */
    public static function delayFor(int $position): int
    {
        return WebScheduler::enabled() ? 0 : $position * self::STAGGER_SECONDS;
    }

    public function queue(Graduate $graduate, bool $reminder = false, int $delaySeconds = 0): void
    {
        $graduate->giveSurveyLink()->forceFill(['status' => 'queued', 'error' => null])->save();

        SendSurveyInvitation::dispatch($graduate->id, $reminder)->delay(now()->addSeconds($delaySeconds));
    }

    /**
     * Emails one graduate's survey link (Add Graduate, Resend, a typed-in email).
     * Without cron it goes out right away instead of waiting in the queue.
     */
    public function send(Graduate $graduate): void
    {
        $graduate->giveSurveyLink()->forceFill(['status' => 'queued', 'error' => null])->save();

        WebScheduler::dispatchUrgent(new SendSurveyInvitation($graduate->id));
    }

    /**
     * @param  iterable<Graduate>  $graduates
     */
    public function queueMany(iterable $graduates, bool $reminder = false): int
    {
        $count = 0;

        foreach ($graduates as $graduate) {
            $this->queue($graduate, $reminder, self::delayFor($count));
            $count++;
        }

        WebScheduler::refresh(); // there are emails to send now

        return $count;
    }

    /**
     * Emailed and not answered yet (for "Send reminder now"). Demo data excluded.
     *
     * @return Collection<int, Graduate>
     */
    public function waitingForReminder(): Collection
    {
        return Graduate::query()
            ->where('is_demo', false)
            ->invited()
            ->withEmail()
            ->whereNull('survey_completed_at')
            ->whereRelation('invitation', 'status', 'sent')
            ->get();
    }

    /**
     * Emailed, not yet answered, and due another reminder under the admin's
     * schedule (every N days, up to a maximum).
     *
     * @return Collection<int, Graduate>
     */
    public function dueForReminder(): Collection
    {
        $cutoff = now()->subDays((int) AppSetting::value('reminder_interval_days', 7));
        $max = (int) AppSetting::value('reminder_max', 3);

        return Graduate::query()
            ->where('is_demo', false) // never email the fake demo addresses
            ->invited()
            ->withEmail()
            ->whereNull('survey_completed_at')
            ->whereHas('invitation', fn (Builder $invitation) => $invitation
                ->where('status', 'sent')
                ->where('reminder_count', '<', $max)
                ->where(function (Builder $query) use ($cutoff) {
                    $query->where('last_reminded_at', '<=', $cutoff)
                        ->orWhere(fn (Builder $q) => $q->whereNull('last_reminded_at')->where('sent_at', '<=', $cutoff));
                }))
            ->get();
    }
}
