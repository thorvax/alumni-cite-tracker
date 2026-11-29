<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\GraduateFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Graduates log in with the "graduate" guard (Student ID Number + password),
 * separate from admins in the users table. password, activated_at and
 * privacy_consented_at are set with forceFill(), never mass assignment.
 *
 * The personal survey link and its email/reminder tracking are in
 * GraduateInvitation (see invitation()). The survey answers are in the
 * latest SurveyResponse (survey_response_id, see surveyAnswers()). Personal and
 * contact details are in GraduateProfile (see profile()).
 *
 * @property Carbon|null $survey_completed_at
 * @property CarbonImmutable|null $survey_updated_at
 * @property CarbonImmutable|null $activated_at
 * @property CarbonImmutable|null $privacy_consented_at
 * @property string|null $password
 */
class Graduate extends Authenticatable
{
    /** @use HasFactory<GraduateFactory> */
    use HasFactory;

    public const STATUSES = ['Employed', 'Self-employed', 'Unemployed', 'Further Studies'];

    /** Statuses that count as "employed" on the dashboard and reports. */
    public const EMPLOYED_STATUSES = ['Employed', 'Self-employed'];

    /** The course and invitation are used almost everywhere a graduate is, so they are always loaded with them. */
    protected $with = ['course', 'invitation'];

    protected $fillable = [
        'student_id',
        'full_name',
        'last_name',
        'email',
        'course_id',
        'year_graduated',
        'employment_status',
        'survey_response_id',
        'survey_completed_at',
        'survey_updated_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'survey_completed_at' => 'datetime',
            'survey_updated_at' => 'datetime',
            'activated_at' => 'datetime',
            'privacy_consented_at' => 'datetime',
            'password' => 'hashed',
            'is_demo' => 'boolean',
        ];
    }

    /**
     * Personal and contact details (null = none yet, e.g. uploaded and not answered).
     *
     * @return HasOne<GraduateProfile, $this>
     */
    public function profile(): HasOne
    {
        return $this->hasOne(GraduateProfile::class);
    }

    /**
     * Saves personal and contact details (keys from GraduateProfile::FIELDS).
     * A profile row is only made when there is at least one detail to keep.
     *
     * @param  array<string, mixed>  $fields
     */
    public function saveProfile(array $fields): void
    {
        $fields = Arr::only($fields, GraduateProfile::FIELDS);

        if ($this->profile === null && array_filter($fields, fn ($value) => filled($value)) === []) {
            return;
        }

        $profile = $this->profile ?? $this->profile()->make();
        $profile->fill($fields)->save();

        $this->setRelation('profile', $profile);
    }

    /**
     * The personal survey link and its email tracking (null = no link yet).
     *
     * @return HasOne<GraduateInvitation, $this>
     */
    public function invitation(): HasOne
    {
        return $this->hasOne(GraduateInvitation::class);
    }

    /**
     * Gives the graduate a personal survey link if they do not have one yet
     * (the same as a bulk upload). An existing link never changes.
     */
    public function giveSurveyLink(): GraduateInvitation
    {
        $invitation = $this->invitation ?? $this->invitation()->create([
            'token' => GraduateInvitation::newToken(),
            'status' => 'pending',
        ]);

        $this->setRelation('invitation', $invitation);

        return $invitation;
    }

    /**
     * @return HasMany<GraduateLoginCode, $this>
     */
    public function loginCodes(): HasMany
    {
        return $this->hasMany(GraduateLoginCode::class);
    }

    /**
     * Announcements sent to this graduate (email status and read time).
     *
     * @return HasMany<AnnouncementRecipient, $this>
     */
    public function announcementRecipients(): HasMany
    {
        return $this->hasMany(AnnouncementRecipient::class);
    }

    /**
     * Announcements sent to this graduate that they have not opened yet
     * (and that are still showing), for the badge in the alumni menu.
     */
    public function unreadAnnouncementCount(): int
    {
        return Announcement::query()
            ->showingNow()
            ->whereHas('recipients', fn (Builder $q) => $q->where('graduate_id', $this->id)->whereNull('read_at'))
            ->count();
    }

    public function isActivated(): bool
    {
        return $this->activated_at !== null;
    }

    /** "dela cruz" matches "Dela  Cruz" (case and extra spaces are ignored). */
    public function hasLastName(string $typed): bool
    {
        $normalize = fn (string $name) => Str::lower(Str::squish($name));

        return $normalize($typed) === $normalize($this->last_name);
    }

    /**
     * The latest survey submission (null = has not answered).
     *
     * @return BelongsTo<SurveyResponse, $this>
     */
    public function surveyResponse(): BelongsTo
    {
        return $this->belongsTo(SurveyResponse::class);
    }

    /**
     * The latest survey answers, keyed by step slug ([] = has not answered).
     *
     * @return array<string, array<string, mixed>>
     */
    public function surveyAnswers(): array
    {
        return $this->surveyResponse->data ?? [];
    }

    /**
     * Every survey submission (first answer and updates), for the update history.
     *
     * @return HasMany<SurveyResponse, $this>
     */
    public function surveyResponses(): HasMany
    {
        return $this->hasMany(SurveyResponse::class);
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** ACT, BLIS, BSIT, or null when the course is not known yet. */
    public function courseCode(): ?string
    {
        return $this->course?->code;
    }

    /**
     * @return array{id: int, student_id: string, name: string, course: string|null, year: int|null, status: string|null}
     */
    public function toRow(): array
    {
        return [
            'id' => $this->id,
            'student_id' => $this->student_id,
            'name' => $this->full_name,
            'course' => $this->courseCode(),
            'year' => $this->year_graduated,
            // People who were invited but have not answered the survey yet.
            'status' => $this->employment_status ?? ($this->invitation !== null ? 'Awaiting survey' : null),
        ];
    }

    /**
     * answered, no_email, or the email's state: pending, queued, sent, failed.
     */
    /**
     * The same rules as invitationStatus(), as a database filter (for paging and counts).
     *
     * @param  Builder<Graduate>  $query
     * @return Builder<Graduate>
     */
    public function scopeInvitationStatus(Builder $query, string $status): Builder
    {
        return match ($status) {
            'answered' => $query->whereNotNull('survey_completed_at'),
            'no_email' => $query->whereNull('survey_completed_at')->withoutEmail(),
            // Brackets around the OR, so it stays inside this graduate's invitation.
            'pending' => $query->whereNull('survey_completed_at')->withEmail()
                ->whereHas('invitation', fn (Builder $q) => $q->where(fn (Builder $q) => $q
                    ->whereNull('status')->orWhereIn('status', ['', 'pending']))),
            default => $query->whereNull('survey_completed_at')->withEmail()
                ->whereRelation('invitation', 'status', $status),
        };
    }

    public function invitationStatus(): string
    {
        if ($this->survey_completed_at !== null) {
            return 'answered';
        }

        if (blank($this->email)) {
            return 'no_email';
        }

        return $this->invitation?->status ?: 'pending';
    }

    /**
     * @return array<string, mixed>
     */
    public function toInvitationRow(): array
    {
        return [
            'id' => $this->id,
            'student_id' => $this->student_id,
            'last_name' => $this->last_name ?? $this->full_name,
            'email' => $this->email,
            'status' => $this->invitationStatus(),
            'error' => $this->invitation?->error,
            'sent_at' => $this->invitation?->sent_at?->format('M j, Y g:i A'),
            'reminders' => $this->invitation->reminder_count ?? 0,
        ];
    }

    /**
     * People who were uploaded and sent (or will be sent) a survey link.
     *
     * @param  Builder<Graduate>  $query
     * @return Builder<Graduate>
     */
    public function scopeInvited(Builder $query): Builder
    {
        return $query->has('invitation');
    }

    /**
     * @param  Builder<Graduate>  $query
     * @return Builder<Graduate>
     */
    public function scopeWithEmail(Builder $query): Builder
    {
        return $query->whereNotNull('email')->where('email', '!=', '');
    }

    /**
     * @param  Builder<Graduate>  $query
     * @return Builder<Graduate>
     */
    public function scopeWithoutEmail(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q->whereNull('email')->orWhere('email', ''));
    }

    /**
     * Matches the name, Student ID Number, course (full name or code like BSIT), year or status.
     *
     * @param  Builder<Graduate>  $query
     * @return Builder<Graduate>
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $like = '%'.$term.'%';

        // Courses whose code or full name contains the search, e.g. "BSIT" or "Library".
        $courses = Course::list()
            ->filter(fn (Course $course) => str_contains(strtolower($course->code), strtolower($term))
                || str_contains(strtolower($course->name), strtolower($term)))
            ->modelKeys();

        return $query->where(function (Builder $q) use ($like, $courses) {
            $q->where('full_name', 'like', $like)
                ->orWhere('student_id', 'like', $like)
                ->orWhere('employment_status', 'like', $like)
                ->orWhere('year_graduated', 'like', $like)
                ->orWhereIn('course_id', $courses);
        });
    }

    /**
     * Builds a graduate record from a completed survey.
     *
     * @param  array<string, array<string, mixed>>  $answers  Answers keyed by step slug.
     */
    public static function fromSurvey(array $answers, SurveyResponse $response, ?self $existing = null): self
    {
        $fromAnswers = self::attributesFromAnswers($answers);
        $profile = Arr::only($fromAnswers, GraduateProfile::FIELDS); // saved in graduate_profiles
        $attributes = Arr::except($fromAnswers, GraduateProfile::FIELDS) + [
            'survey_response_id' => $response->id,
            'survey_completed_at' => now(),
        ];

        // A logged-in graduate updates the record the upload created. When they
        // answered before, keep the first date and record this as an update
        // (which parts changed is saved on the new response).
        if ($existing !== null) {
            if ($existing->survey_completed_at !== null) {
                $attributes['survey_completed_at'] = $existing->survey_completed_at;
                $attributes['survey_updated_at'] = now();
                $response->update(['changes' => self::changedParts($existing->surveyAnswers(), $answers)]);
            }

            $existing->update($attributes);
            $existing->saveProfile($profile);
            $existing->setRelation('surveyResponse', $response); // the new latest one

            return $existing;
        }

        $graduate = self::create($attributes);
        $graduate->saveProfile($profile);

        return $graduate;
    }

    /**
     * A temporary (never saved) graduate filled from one submission's answers,
     * to show an older version in the update history.
     */
    public static function snapshotOf(SurveyResponse $response): self
    {
        $fromAnswers = self::attributesFromAnswers($response->data ?? []);

        return (new self)
            ->forceFill(Arr::except($fromAnswers, GraduateProfile::FIELDS))
            ->setRelation('profile', new GraduateProfile(Arr::only($fromAnswers, GraduateProfile::FIELDS)))
            ->setRelation('surveyResponse', $response);
    }

    /**
     * The graduate fields that come from a set of survey answers (also used to
     * show an older submission in the update history).
     *
     * @param  array<string, array<string, mixed>>  $answers  Answers keyed by step slug.
     * @return array<string, mixed>
     */
    public static function attributesFromAnswers(array $answers): array
    {
        $general = $answers['general-information'] ?? [];
        $education = $answers['educational-background'] ?? [];

        $name = collect([$general['first_name'] ?? null, $general['middle_name'] ?? null, $general['last_name'] ?? null])
            ->filter()
            ->implode(' ');

        // Only the house/building/street part: barangay, city, province and
        // region have their own columns (from the PSGC lists).
        $address = trim((string) ($general['house_no'] ?? ''));

        return [
            'full_name' => $name,
            'last_name' => $general['last_name'] ?? null,
            'email' => $general['email'] ?? null,
            'birth_date' => $general['birth_date'] ?? null,
            'gender' => isset($general['sex']) ? ucfirst((string) $general['sex']) : null,
            'civil_status' => $general['civil_status'] ?? null,
            'contact_number' => $general['mobile_primary'] ?? null,
            'current_address' => $address !== '' ? $address : null,
            'region' => $general['region'] ?? null,
            'province' => $general['province'] ?? null,
            'city' => $general['city'] ?? null,
            'barangay' => $general['barangay'] ?? null,
            'course_id' => Course::idFor($education['course'] ?? null),
            'year_graduated' => $education['year_graduated'] ?? null,
            'employment_status' => self::statusFromSurvey($answers),
        ];
    }

    /** Survey steps and how they are named in "Changed: ...". */
    public const SURVEY_PARTS = [
        'general-information' => 'Personal Information',
        'educational-background' => 'Educational Background',
        'trainings' => 'Trainings / Further Studies',
        'employment-data' => 'Employment Data',
        'first-current-job' => 'First / Current Job',
        'need-help' => 'Help Needed',
        'referral-submit' => 'Referrals',
    ];

    /**
     * Which survey parts are different between the old and the new answers.
     * Ticks that are not data (certify, privacy), blanks, the order of ticked
     * choices and 2023 vs "2023" do not count as changes.
     *
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     * @return list<string>
     */
    public static function changedParts(array $old, array $new): array
    {
        $changed = [];

        foreach (self::SURVEY_PARTS as $step => $title) {
            $before = self::comparable(array_diff_key((array) ($old[$step] ?? []), ['certify' => true, 'privacy' => true]));
            $after = self::comparable(array_diff_key((array) ($new[$step] ?? []), ['certify' => true, 'privacy' => true]));

            if ($before !== $after) {
                $changed[] = $title;
            }
        }

        return $changed;
    }

    private static function comparable(mixed $value): mixed
    {
        if (is_array($value)) {
            $items = array_filter(
                array_map(fn ($item) => self::comparable($item), $value),
                fn ($item) => $item !== null && $item !== [],
            );

            if (array_is_list($value)) {
                $items = array_values($items);
                sort($items);
            } else {
                ksort($items);
            }

            return $items;
        }

        if ($value === null || $value === '') {
            return null;
        }

        return is_bool($value) ? ($value ? '1' : '0') : (is_scalar($value) ? trim((string) $value) : null);
    }

    /**
     * @param  array<string, array<string, mixed>>  $answers
     */
    public static function statusFromSurvey(array $answers): string
    {
        $employment = $answers['employment-data'] ?? [];

        if (($employment['employed'] ?? null) === 'yes') {
            $selfEmployed = ($employment['employment_status'] ?? null) === 'self_employed'
                || ($employment['employment_sector'] ?? null) === 'entrepreneurial';

            return $selfEmployed ? 'Self-employed' : 'Employed';
        }

        $reasons = (array) ($employment['not_employed_reasons'] ?? []);

        return in_array('advance_study', $reasons, true) ? 'Further Studies' : 'Unemployed';
    }
}
