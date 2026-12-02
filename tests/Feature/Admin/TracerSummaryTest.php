<?php

use App\Models\Course;
use App\Models\Graduate;
use App\Models\User;
use App\Support\Reports\TracerSummary;
use Database\Factories\GraduateFactory;
use Inertia\Testing\AssertableInertia as Assert;
use OpenSpout\Reader\XLSX\Reader;

const TRACER_BSIT = 'Bachelor of Science in Information and Technology';
const TRACER_ACT = 'Associate in Computer Technology';

beforeEach(function () {
    $this->admin = User::factory()->create();
});

/** A graduate who answered, with chosen Employment Data and first/current-job answers. */
function traced(string $course, int $year, array $employment, array $job = []): Graduate
{
    $survey = GraduateFactory::surveyAnswers('Employed', $course, $year);
    $survey['employment-data'] = $employment;
    $survey['first-current-job'] = $job;

    return Graduate::factory()->withAnswers($survey)->create([
        'course_id' => Course::idFor($course),
        'year_graduated' => $year,
        'survey_completed_at' => now(),
    ]);
}

it('counts each tracer column per program and year from the answers', function () {
    traced(TRACER_BSIT, 2025, [
        'employed' => 'yes', 'employment_status' => 'regular', 'employment_sector' => 'government', 'place_of_work' => 'local', 'first_job' => 'yes',
    ], ['first_related' => 'yes', 'first_time_to_land' => 'Within 3 months']);

    traced(TRACER_BSIT, 2025, [
        'employed' => 'yes', 'employment_status' => 'self_employed', 'employment_sector' => 'entrepreneurial', 'place_of_work' => 'abroad', 'first_job' => 'no',
    ], ['current_related' => 'no']);

    traced(TRACER_BSIT, 2025, [
        'employed' => 'no', 'not_employed_reasons' => ['advance_study', 'health'],
    ]);

    traced(TRACER_BSIT, 2025, [
        'employed' => 'yes', 'employment_status' => 'regular', 'employment_sector' => 'private', 'place_of_work' => 'local', 'first_job' => 'yes',
    ], ['first_related' => 'yes', 'first_time_to_land' => 'More than 12 months']);

    // Uploaded but not answered yet: a graduate, not traced.
    Graduate::factory()->notAnswered()->create(['course_id' => Course::idFor(TRACER_BSIT), 'year_graduated' => 2025]);

    // Another program and year: its own row.
    traced(TRACER_ACT, 2024, ['employed' => 'never', 'not_employed_reasons' => ['no_opportunity']]);

    // No year graduated: cannot be placed in a row.
    Graduate::factory()->notAnswered()->create(['course_id' => Course::idFor(TRACER_BSIT), 'year_graduated' => null]);

    $rows = collect((new TracerSummary)->rows())->keyBy(fn ($row) => $row['program'].' '.$row['year']);

    expect($rows)->toHaveCount(2)
        ->and($rows['Bachelor of Science in Information and Technology (BSIT) 2025'])->toMatchArray([
            'graduates' => 5,
            'traced' => 4,
            'aligned' => 2,
            'notAligned' => 1,
            'selfEmployed' => 1,
            'furtherStudies' => 1,
            'government' => 1,
            'private' => 1,
            'entrepreneurial' => 1,
            'local' => 2,
            'abroad' => 1,
            'within3' => 1,
            'within6' => 0,
            'beyond12' => 1,
        ])
        ->and($rows['Associate in Computer Technology (ACT) 2024'])->toMatchArray([
            'graduates' => 1,
            'traced' => 1,
            'aligned' => 0,
            'furtherStudies' => 0,
        ]);
});

it('shows the summary on the Reports page with the filters applied', function () {
    traced(TRACER_BSIT, 2025, ['employed' => 'no', 'not_employed_reasons' => ['advance_study']]);
    traced(TRACER_ACT, 2024, ['employed' => 'no', 'not_employed_reasons' => ['health']]);

    $this->actingAs($this->admin)
        ->get('/reports?course=BSIT')
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/reports')
            ->where('tracer.surveyYear', (int) now()->year)
            ->has('tracer.rows', 1)
            ->where('tracer.rows.0.year', 2025)
            ->where('tracer.rows.0.furtherStudies', 1));
});

it('exports the summary as Excel in the instructor layout', function () {
    traced(TRACER_BSIT, 2025, [
        'employed' => 'yes', 'employment_status' => 'regular', 'employment_sector' => 'government', 'place_of_work' => 'local', 'first_job' => 'yes',
    ], ['first_related' => 'yes', 'first_time_to_land' => '4 to 6 months']);

    $response = $this->actingAs($this->admin)->get('/reports/tracer-export')->assertOk();

    $reader = new Reader;
    $reader->open($response->getFile()->getPathname());
    $rows = [];
    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $rows[] = $row->toArray();
        }
    }
    $reader->close();

    expect($rows[0][4])->toBe('Relevance of Employment')
        ->and($rows[0][14])->toBe('Number of Graduates Employed within the following Period')
        ->and($rows[1][0])->toBe('Year of Survey')
        ->and($rows[1][18])->toBe('Beyond 12 Months')
        ->and($rows[2])->toBe([
            (int) now()->year, 2025, 'Bachelor of Science in Information and Technology (BSIT)',
            1, 1, 1, 0, 0, 0, 1, 0, 0, 1, 0, 0, 1, 0, 0, 0,
        ]);
});

it('only lets admins download the tracer summary', function () {
    $this->get('/reports/tracer-export')->assertRedirect('/login');
});

it('moves saved time-to-first-job answers to the new choices', function () {
    $old = ['Less than a month' => 'Within 3 months', '1 to 6 months' => '4 to 6 months', '7 to 11 months' => '10 to 12 months', '2 years to less than 3 years' => 'More than 12 months', 'other' => 'other'];

    $graduates = collect($old)->map(fn ($answer) => traced(TRACER_BSIT, 2023, ['employed' => 'yes', 'first_job' => 'yes'], ['first_time_to_land' => $answer]));

    (require database_path('migrations/2026_12_02_000000_change_time_to_land_choices.php'))->up();

    foreach ($graduates as $before => $graduate) {
        expect($graduate->fresh()->surveyAnswers()['first-current-job']['first_time_to_land'])->toBe($old[$before]);
    }
});
