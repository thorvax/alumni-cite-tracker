<?php

namespace App\Jobs;

use App\Mail\SurveyInvitationMail;
use App\Models\Graduate;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Emails one graduate their personal survey link (or a reminder) and records
 * whether it went through, so the upload page can show sent or failed.
 */
class SendSurveyInvitation implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(
        public int $graduateId,
        public bool $reminder = false,
    ) {}

    public function handle(): void
    {
        $graduate = Graduate::find($this->graduateId);
        $invitation = $graduate?->invitation;

        // They answered in the meantime, or there is nobody (or no link) to email.
        if ($graduate === null || $invitation === null || $graduate->survey_completed_at !== null || blank($graduate->email)) {
            return;
        }

        try {
            Mail::to($graduate->email)->send(new SurveyInvitationMail($graduate, $this->reminder));
        } catch (Throwable $exception) {
            $this->markFailed($graduate, $exception);

            return;
        }

        $invitation->forceFill([
            'status' => 'sent',
            'error' => null,
            // The first email sets the sent time; reminders only count up.
            'sent_at' => $this->reminder ? $invitation->sent_at : now(),
            'reminder_count' => $this->reminder ? $invitation->reminder_count + 1 : $invitation->reminder_count,
            'last_reminded_at' => $this->reminder ? now() : $invitation->last_reminded_at,
        ])->save();
    }

    /**
     * Runs if the job itself crashes (for example the worker is stopped mid-send).
     */
    public function failed(Throwable $exception): void
    {
        $graduate = Graduate::find($this->graduateId);

        if ($graduate !== null) {
            $this->markFailed($graduate, $exception);
        }
    }

    private function markFailed(Graduate $graduate, Throwable $exception): void
    {
        $graduate->invitation?->forceFill([
            'status' => 'failed',
            'error' => Str::limit($exception->getMessage(), 240),
        ])->save();
    }
}
