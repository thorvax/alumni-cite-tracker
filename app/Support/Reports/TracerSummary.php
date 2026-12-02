<?php

namespace App\Support\Reports;

use App\Models\Course;
use App\Models\Graduate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use stdClass;

/**
 * The tracer study summary the instructor asked for (same columns as
 * "CITE_Tracer_Studies.xlsx"): one row per program and year graduated.
 *
 * Every number is counted from the database:
 *   graduates         = graduate records of that program and year (from Bulk Upload / Add Graduate)
 *   traced            = those who completed the survey
 *   aligned / not     = employed, job related to the course (first or current job) yes / no
 *   selfEmployed      = employed, type of employment "Self-employed"
 *   furtherStudies    = not employed because of "Advance or further study"
 *   government / private / entrepreneurial = sector of the present job
 *   local / abroad    = place of work
 *   within3 ... beyond12 = time to land the first job (only asked when the present job is the first job)
 */
class TracerSummary
{
    /** Column keys, in the same order as the instructor's file (after Year, Year covered, Program). */
    public const COLUMNS = [
        'graduates', 'traced', 'aligned', 'notAligned', 'selfEmployed', 'furtherStudies',
        'government', 'private', 'entrepreneurial', 'local', 'abroad',
        'within3', 'within6', 'within9', 'within12', 'beyond12',
    ];

    /** Time to land the first job (GraduateReport::TIME_TO_LAND) => column. */
    private const PERIOD_COLUMN = [
        'Within 3 months' => 'within3',
        '4 to 6 months' => 'within6',
        '7 to 9 months' => 'within9',
        '10 to 12 months' => 'within12',
        'More than 12 months' => 'beyond12',
    ];

    public function __construct(
        private ?Course $course = null,
        private ?int $year = null,
    ) {}

    /** "Year of Survey": the year the report is made. */
    public static function surveyYear(): int
    {
        return (int) now()->year;
    }

    /**
     * One row per program and year graduated, newest year first within each program.
     * Graduates without a course or year cannot be placed in a row and are left out.
     *
     * @return list<array<string, int|string>>
     */
    public function rows(): array
    {
        $rows = [];

        // Columns D and E: one grouped query.
        $this->graduates()
            ->groupBy('course_id', 'year_graduated')
            ->select(['course_id', 'year_graduated'])
            ->selectRaw('count(*) as graduates')
            ->selectRaw('sum(case when survey_completed_at is not null then 1 else 0 end) as traced')
            ->toBase()
            ->get()
            ->each(function (stdClass $group) use (&$rows) {
                $row = &self::row($rows, (int) $group->course_id, (int) $group->year_graduated);
                $row['graduates'] = (int) $group->graduates;
                $row['traced'] = (int) $group->traced;
            });

        // The other columns: a few answers of each respondent's latest survey.
        foreach ($this->answers() as $answer) {
            $row = &self::row($rows, (int) $answer->course_id, (int) $answer->year_graduated);

            foreach (self::columnsFor($answer) as $column) {
                $row[$column]++;
            }

            unset($row);
        }

        $order = Course::list()->pluck('id')->flip();

        return array_values(collect($rows)
            ->sortBy([
                fn (array $a, array $b) => $order->get($a['course_id']) <=> $order->get($b['course_id']),
                fn (array $a, array $b) => $b['year'] <=> $a['year'],
            ])
            ->map(fn (array $row) => collect($row)->except('course_id')->all())
            ->all());
    }

    /**
     * Which columns one respondent counts in.
     *
     * @param  stdClass  $answer  one row of answers()
     * @return list<string>
     */
    private static function columnsFor(stdClass $answer): array
    {
        $columns = [];

        if (self::clean($answer->employed) === 'yes') {
            $related = self::clean($answer->first_related) ?? self::clean($answer->current_related);

            if ($related === 'yes') {
                $columns[] = 'aligned';
            } elseif ($related === 'no') {
                $columns[] = 'notAligned';
            }

            if (self::clean($answer->employment_status) === 'self_employed') {
                $columns[] = 'selfEmployed';
            }

            $sector = self::clean($answer->employment_sector);
            if (in_array($sector, ['government', 'private', 'entrepreneurial'], true)) {
                $columns[] = $sector;
            }

            $place = self::clean($answer->place_of_work);
            if (in_array($place, ['local', 'abroad'], true)) {
                $columns[] = $place;
            }

            $period = self::PERIOD_COLUMN[self::clean($answer->first_time_to_land) ?? ''] ?? null;
            if ($period !== null) {
                $columns[] = $period;
            }
        }

        // A list saved as JSON, e.g. ["advance_study","health"].
        $reasons = json_decode((string) self::clean($answer->not_employed_reasons), true);
        if (is_array($reasons) && in_array('advance_study', $reasons, true)) {
            $columns[] = 'furtherStudies';
        }

        return $columns;
    }

    /**
     * Graduates that match the filters and can be placed in a row.
     *
     * @return Builder<Graduate>
     */
    private function graduates(): Builder
    {
        return Graduate::query()
            ->whereNotNull('course_id')
            ->whereNotNull('year_graduated')
            ->when($this->course !== null, fn (Builder $q) => $q->where('course_id', $this->course?->id))
            ->when($this->year !== null, fn (Builder $q) => $q->where('year_graduated', $this->year));
    }

    /**
     * The answers this report needs, one row per respondent (only these few
     * fields are read, never names or other details).
     *
     * @return Collection<int, stdClass>
     */
    private function answers(): Collection
    {
        $fields = [
            'employment-data' => ['employed', 'employment_status', 'employment_sector', 'place_of_work', 'not_employed_reasons'],
            'first-current-job' => ['first_related', 'current_related', 'first_time_to_land'],
        ];

        $select = ['graduates.course_id', 'graduates.year_graduated'];
        foreach ($fields as $step => $keys) {
            foreach ($keys as $key) {
                $select[] = "survey_responses.data->{$step}->{$key} as {$key}";
            }
        }

        return $this->graduates()
            ->whereNotNull('survey_completed_at')
            ->join('survey_responses', 'survey_responses.id', '=', 'graduates.survey_response_id')
            ->select($select)
            ->toBase()
            ->get();
    }

    /**
     * The row for one program and year, made with zeros the first time.
     *
     * @param  array<string, array<string, int|string>>  $rows
     * @return array<string, int|string>
     */
    private static function &row(array &$rows, int $courseId, int $year): array
    {
        $key = $courseId.'-'.$year;

        if (! isset($rows[$key])) {
            $course = Course::list()->firstWhere('id', $courseId);

            $rows[$key] = [
                'course_id' => $courseId,
                'year' => $year,
                'program' => $course !== null ? "{$course->name} ({$course->code})" : 'Unknown',
            ] + array_fill_keys(self::COLUMNS, 0);
        }

        return $rows[$key];
    }

    /** MySQL returns the text "null" for a JSON null; treat it (and blanks) as no answer. */
    private static function clean(mixed $value): ?string
    {
        if ($value === null || $value === '' || $value === 'null') {
            return null;
        }

        return is_scalar($value) ? (string) $value : null;
    }
}
