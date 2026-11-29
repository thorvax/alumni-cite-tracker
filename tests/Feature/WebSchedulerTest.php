<?php

use App\Mail\LoginCodeMail;
use App\Mail\SurveyInvitationMail;
use App\Models\Announcement;
use App\Models\AppSetting;
use App\Models\Graduate;
use App\Models\User;
use App\Services\InvitationService;
use App\Services\LoginCodeService;
use App\Support\WebScheduler;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/** Turns the web scheduler on, with a real database queue like on InfinityFree. */
function webSchedulerOn(): void
{
    config(['cite.web_scheduler.enabled' => true, 'queue.default' => 'database']);
}

function scheduledAnnouncement(DateTimeInterface $publishAt): Announcement
{
    return Announcement::factory()->create([
        'status' => 'scheduled',
        'publish_at' => $publishAt,
        'send_email' => false,
    ]);
}

it('does nothing when it is off (a server with cron)', function () {
    $announcement = scheduledAnnouncement(now()->subHour());

    $this->get('/')->assertOk();

    expect($announcement->fresh()->status)->toBe('scheduled');
});

it('lets an admin run a due scheduled announcement right away', function () {
    webSchedulerOn();
    $announcement = scheduledAnnouncement(now()->subMinute());

    expect(app(WebScheduler::class)->tick(byAdmin: true))->toBeTrue()
        ->and($announcement->fresh()->status)->toBe('sent');
});

it('makes visitors wait a few minutes so an online admin runs it instead', function () {
    webSchedulerOn();
    $announcement = scheduledAnnouncement(now()->subMinutes(5));

    expect(app(WebScheduler::class)->tick(byAdmin: false))->toBeFalse()
        ->and($announcement->fresh()->status)->toBe('scheduled');

    $this->travel(6)->minutes(); // now overdue by more than the 10-minute grace

    $this->get('/')->assertOk(); // any visitor's page view

    expect($announcement->fresh()->status)->toBe('sent');
});

it('does not run anything before it is due', function () {
    webSchedulerOn();
    $announcement = scheduledAnnouncement(now()->addHour());

    expect(app(WebScheduler::class)->tick(byAdmin: true))->toBeFalse()
        ->and($announcement->fresh()->status)->toBe('scheduled');
});

it('runs reminders once a day from the reminder hour', function () {
    webSchedulerOn();
    AppSetting::set('reminder_enabled', true);
    AppSetting::set('reminder_hour', 18);
    $scheduler = app(WebScheduler::class);

    $this->travelTo(now()->setTime(6, 0));
    expect($scheduler->remindersDueAt()?->format('H:i'))->toBe('18:00')
        ->and($scheduler->tick(byAdmin: true))->toBeFalse();

    $this->travelTo(now()->setTime(19, 30)); // nobody visited at 18:00 exactly: still sent later
    expect($scheduler->tick(byAdmin: true))->toBeTrue()
        ->and(AppSetting::value(WebScheduler::REMINDERS_LAST_RUN))->not->toBeNull()
        ->and($scheduler->remindersDueAt()?->isTomorrow())->toBeTrue()
        ->and($scheduler->tick(byAdmin: true))->toBeFalse(); // already ran today
});

it('has nothing to do when both reminders are turned off', function () {
    webSchedulerOn();

    expect(app(WebScheduler::class)->remindersDueAt())->toBeNull()
        ->and(app(WebScheduler::class)->nextDue())->toBeNull();
});

it('sends queued bulk emails in a short batch', function () {
    webSchedulerOn();
    Mail::fake();
    $graduates = Graduate::factory()->count(3)->notAnswered(['status' => 'pending', 'sent_at' => null])->create();

    app(InvitationService::class)->queueMany($graduates);
    expect(DB::table('jobs')->count())->toBe(3);

    app(WebScheduler::class)->tick(byAdmin: true);

    Mail::assertSent(SurveyInvitationMail::class, 3);
    expect(DB::table('jobs')->count())->toBe(0)
        ->and($graduates->first()->fresh()->invitation->status)->toBe('sent');
});

it('sends a login code right away when there is no cron', function () {
    Mail::fake();
    $graduate = Graduate::factory()->invited()->create();

    app(LoginCodeService::class)->send($graduate, 'activate');
    Mail::assertQueued(LoginCodeMail::class); // normal server: through the queue

    webSchedulerOn();
    app(LoginCodeService::class)->send($graduate, 'activate');
    Mail::assertSent(LoginCodeMail::class); // no cron: sent at once
});

it('sends a single Resend right away when there is no cron', function () {
    webSchedulerOn();
    Mail::fake();
    $graduate = Graduate::factory()->notAnswered(['status' => 'failed'])->create();

    $this->actingAs(User::factory()->create())
        ->post("/graduates/import/{$graduate->id}/resend")
        ->assertRedirect();

    Mail::assertSent(SurveyInvitationMail::class, 1);
    expect(DB::table('jobs')->count())->toBe(0)
        ->and($graduate->fresh()->invitation->status)->toBe('sent');
});

it('skips quietly when the check itself fails', function () {
    webSchedulerOn();
    config(['cache.default' => 'database', 'cache.stores.database.table' => 'no_such_table']);

    expect(app(WebScheduler::class)->tick(byAdmin: true))->toBeFalse();
});

it('answers the admin panel ping only for admins', function () {
    $this->post('/admin/web-scheduler/tick')->assertRedirect('/login');

    webSchedulerOn();
    scheduledAnnouncement(now()->subMinute());

    $this->actingAs(User::factory()->create())
        ->post('/admin/web-scheduler/tick')
        ->assertOk()
        ->assertJson(['enabled' => true, 'ran' => true]);
});

it('tells the admin panel how often to ping, only when it is on', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)->get('/dashboard')
        ->assertInertia(fn ($page) => $page->where('webScheduler', null));

    webSchedulerOn();

    $this->actingAs($admin)->get('/dashboard')
        ->assertInertia(fn ($page) => $page->where('webScheduler.ping_seconds', 60));
});
