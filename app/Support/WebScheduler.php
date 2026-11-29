<?php

namespace App\Support;

use App\Models\Announcement;
use App\Models\AppSetting;
use App\Services\AnnouncementService;
use App\Services\ReminderRunner;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Runs the scheduled email tasks on hosting without cron (InfinityFree).
 *
 * Instead of a timer, it keeps one "next due" time. A request only compares
 * the clock with it, which costs almost nothing. Once something is due:
 *  - an admin's open panel (background ping) runs it right away;
 *  - any other visitor runs it only after the "visitor grace" minutes, so an
 *    online admin normally does the work.
 * A run publishes due scheduled announcements, queues due reminders (once a
 * day, from the reminder hour on Settings), and sends queued emails for a few
 * seconds. The rest waits for the next run. Turn it on with CITE_WEB_SCHEDULER=true.
 */
final class WebScheduler
{
    /** Cached "next due" time (unix seconds; 0 = nothing is waiting). */
    public const NEXT_DUE_KEY = 'web_scheduler.next_due';

    /** AppSetting: when the automatic reminders last ran. */
    public const REMINDERS_LAST_RUN = 'web_scheduler_reminders_last_run';

    private const LOCK_KEY = 'web_scheduler.lock';

    public function __construct(
        private readonly AnnouncementService $announcements,
        private readonly ReminderRunner $reminders,
    ) {}

    public static function enabled(): bool
    {
        return (bool) config('cite.web_scheduler.enabled');
    }

    /** Something new was scheduled or queued: work out the next due time again. */
    public static function refresh(): void
    {
        if (self::enabled()) {
            Cache::forget(self::NEXT_DUE_KEY);
        }
    }

    /**
     * Sends an email job now when there is no cron (someone is waiting for it),
     * otherwise puts it in the queue as usual.
     */
    public static function dispatchUrgent(object $job): void
    {
        self::enabled() ? dispatch_sync($job) : dispatch($job);
    }

    /**
     * Runs the due tasks if any. Returns true when it ran.
     *
     * @param  bool  $byAdmin  An admin triggered it (no waiting time).
     */
    public function tick(bool $byAdmin): bool
    {
        if (! self::enabled()) {
            return false;
        }

        try {
            $next = $this->nextDue();
            $grace = $byAdmin ? 0 : (int) config('cite.web_scheduler.visitor_grace_minutes');

            if ($next === null || $next->greaterThan(now()->subMinutes($grace))) {
                return false;
            }

            // Only one run at a time, even when many people open the site together.
            $lock = Cache::lock(self::LOCK_KEY, $this->batchSeconds() + 60);

            if (! $lock->get()) {
                return false;
            }
        } catch (Throwable $exception) {
            // E.g. the database is briefly unavailable: skip; the next visit checks again.
            Log::warning('Web scheduler check skipped: '.$exception->getMessage());

            return false;
        }

        try {
            $this->run();
        } catch (Throwable $exception) {
            // Never break the page someone is looking at; the next run tries again.
            Log::error('Web scheduler run failed: '.$exception->getMessage(), ['exception' => $exception]);
        } finally {
            $lock->release();
            Cache::forget(self::NEXT_DUE_KEY);
        }

        return true;
    }

    /**
     * One run: scheduled announcements, then reminders (if due), then a short batch of emails.
     *
     * @return array{announcements: int, reminders: array{survey: int|null, update: int|null}|null}
     */
    public function run(): array
    {
        $published = count($this->announcements->publishDue());

        $reminders = null;
        $remindersDue = $this->remindersDueAt();

        if ($remindersDue !== null && ! $remindersDue->isFuture()) {
            $reminders = $this->reminders->run();
            AppSetting::set(self::REMINDERS_LAST_RUN, now()->toIso8601String());
        }

        $this->sendQueuedEmails();

        return ['announcements' => $published, 'reminders' => $reminders];
    }

    /** The earliest time something is due (null = nothing is waiting). */
    public function nextDue(): ?CarbonImmutable
    {
        $timestamp = (int) Cache::remember(
            self::NEXT_DUE_KEY,
            now()->addMinutes(10), // also picks up changes made some other way
            fn () => $this->computeNextDue()?->getTimestamp() ?? 0,
        );

        return $timestamp > 0 ? CarbonImmutable::createFromTimestamp($timestamp, config('app.timezone')) : null;
    }

    private function computeNextDue(): ?CarbonImmutable
    {
        $times = array_filter([
            $this->announcementsDueAt(),
            $this->remindersDueAt(),
            $this->emailsDueAt(),
        ]);

        return $times === [] ? null : min($times);
    }

    /** The earliest scheduled announcement. */
    private function announcementsDueAt(): ?CarbonImmutable
    {
        $publishAt = Announcement::query()->where('status', 'scheduled')->min('publish_at');

        return $publishAt === null ? null : CarbonImmutable::parse($publishAt);
    }

    /**
     * Reminders run once a day from the hour on Settings: today at that hour if
     * they have not run since, otherwise tomorrow. Null when both are turned off.
     */
    public function remindersDueAt(): ?CarbonImmutable
    {
        if (! ReminderRunner::anyEnabled()) {
            return null;
        }

        $todayAt = CarbonImmutable::now()->setTime((int) AppSetting::value('reminder_hour', 8), 0);
        $lastRun = AppSetting::value(self::REMINDERS_LAST_RUN);

        if ($lastRun === null || CarbonImmutable::parse((string) $lastRun)->lessThan($todayAt)) {
            return $todayAt;
        }

        return $todayAt->addDay();
    }

    /** The earliest queued email (now, if one is already waiting). */
    private function emailsDueAt(): ?CarbonImmutable
    {
        $availableAt = DB::table($this->jobsTable())->min('available_at');

        return $availableAt === null ? null : CarbonImmutable::createFromTimestamp((int) $availableAt, config('app.timezone'));
    }

    /**
     * Sends queued emails for a few seconds (well under the host's PHP time
     * limit). Anything left is sent on the next run.
     */
    private function sendQueuedEmails(): void
    {
        if (DB::table($this->jobsTable())->where('available_at', '<=', now()->getTimestamp())->doesntExist()) {
            return;
        }

        Artisan::call('queue:work', [
            'connection' => 'database',
            '--stop-when-empty' => true,
            '--max-time' => $this->batchSeconds(),
            '--tries' => 1,
            '--sleep' => 0,
        ]);
    }

    private function batchSeconds(): int
    {
        return max(1, (int) config('cite.web_scheduler.batch_seconds'));
    }

    private function jobsTable(): string
    {
        return (string) config('queue.connections.database.table', 'jobs');
    }
}
