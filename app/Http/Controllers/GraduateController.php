<?php

namespace App\Http\Controllers;

use App\Http\Requests\GraduateRequest;
use App\Models\Graduate;
use App\Services\InvitationService;
use App\Services\UpdateReminderService;
use App\Support\GraduateSections;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GraduateController extends Controller
{
    /** Choices for "Show [n] per page" on the graduates list. */
    public const PER_PAGE_OPTIONS = [5, 10, 25, 50, 100];

    public const DEFAULT_PER_PAGE = 10;

    public function index(Request $request): Response|RedirectResponse
    {
        $term = $request->string('q')->toString();

        // Only the listed sizes are allowed, so nobody can ask for 100000 rows.
        $perPage = $request->integer('per_page', self::DEFAULT_PER_PAGE);
        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = self::DEFAULT_PER_PAGE;
        }

        $graduates = Graduate::query()
            ->search($term)
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        // A page number past the end (typed in, or after showing more per page) goes to the last page.
        if ($graduates->currentPage() > $graduates->lastPage()) {
            return to_route('graduates.index', [...$request->query(), 'page' => $graduates->lastPage()]);
        }

        return Inertia::render('admin/graduates/index', [
            'graduates' => $graduates->through(fn (Graduate $graduate) => $graduate->toRow()),
            'filters' => ['q' => $term, 'per_page' => $perPage],
            'perPageOptions' => self::PER_PAGE_OPTIONS,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/graduates/create');
    }

    public function store(GraduateRequest $request, InvitationService $invitations): RedirectResponse
    {
        $graduate = Graduate::create($request->graduateAttributes());
        $graduate->saveProfile($request->profileAttributes());
        $this->giveSurveyLink($graduate);

        // "Email the survey link now" (ticked by default on Add Graduate).
        if ($request->boolean('send_invite') && $graduate->invitation !== null && filled($graduate->email)) {
            $invitations->queue($graduate);
        }

        return to_route('graduates.show', $graduate);
    }

    public function show(Request $request, Graduate $graduate, UpdateReminderService $updates): Response
    {
        return Inertia::render('admin/graduates/show', [
            'graduate' => [
                'id' => $graduate->id,
                'name' => $graduate->full_name,
                'course' => $graduate->courseCode(),
                'year' => $graduate->year_graduated,
                // For the printed record.
                'student_id' => $graduate->student_id,
                'course_name' => $graduate->course?->name,
                'answered_at' => $graduate->survey_completed_at?->format('F j, Y'),
                'updated_at' => $graduate->survey_updated_at?->format('F j, Y'),
            ],
            'sections' => GraduateSections::for($graduate),
            // "Send update reminder" (answered, has an email and a link, not demo data).
            'updateReminder' => [
                'can' => $updates->canRemind($graduate),
                'last' => $graduate->invitation?->last_update_reminder_at?->format('F j, Y g:i A'),
            ],
            'flash' => $request->session()->get('status'),
        ]);
    }

    /**
     * Emails this graduate a "please update your answers" reminder now, by hand.
     */
    public function sendUpdateReminder(Graduate $graduate, UpdateReminderService $updates): RedirectResponse
    {
        if (! $updates->canRemind($graduate)) {
            return back()->with('status', 'This graduate cannot be sent an update reminder (they need to have answered, with an email and a survey link).');
        }

        $updates->queue($graduate);

        return back()->with('status', 'Update reminder queued for this graduate.');
    }

    public function edit(Graduate $graduate): Response
    {
        return Inertia::render('admin/graduates/edit', [
            'graduate' => [
                'id' => $graduate->id,
                'full_name' => $graduate->full_name,
                'birth_date' => $graduate->profile?->birth_date?->format('Y-m-d'),
                'gender' => $graduate->profile?->gender,
                'civil_status' => $graduate->profile?->civil_status,
                'email' => $graduate->email,
                'contact_number' => $graduate->profile?->contact_number,
                'current_address' => $graduate->profile?->current_address,
                'region' => $graduate->profile?->region,
                'province' => $graduate->profile?->province,
                'city' => $graduate->profile?->city,
                'barangay' => $graduate->profile?->barangay,
                'student_id' => $graduate->student_id,
                'last_name' => $graduate->last_name,
                'course' => $graduate->course?->name,
                'year_graduated' => $graduate->year_graduated !== null ? (string) $graduate->year_graduated : null,
                'employment_status' => $graduate->employment_status,
            ],
            // Already has a personal survey link (uploaded, or given a Student ID before).
            'hasLink' => $graduate->invitation !== null,
        ]);
    }

    public function update(GraduateRequest $request, Graduate $graduate): RedirectResponse
    {
        $graduate->update($request->graduateAttributes());
        $graduate->saveProfile($request->profileAttributes());
        $this->giveSurveyLink($graduate);

        return to_route('graduates.show', $graduate);
    }

    /**
     * A graduate with a Student ID gets a personal survey link, the same as a
     * bulk upload: they then appear on the Bulk Upload page (email status,
     * Resend, reminders) and can activate an alumni account.
     */
    private function giveSurveyLink(Graduate $graduate): void
    {
        if (filled($graduate->student_id)) {
            $graduate->giveSurveyLink(); // does nothing if they already have one
        }
    }
}
