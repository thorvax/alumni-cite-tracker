<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\Graduate;
use App\Models\GraduateInvitation;
use App\Models\GraduateProfile;
use App\Models\SurveyResponse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Graduate>
 */
class GraduateFactory extends Factory
{
    protected $model = Graduate::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $roll = fake()->numberBetween(1, 100);

        // About 72% employed (a few of them self-employed), 14% unemployed, 14% further studies.
        $status = match (true) {
            $roll <= 65 => 'Employed',
            $roll <= 72 => 'Self-employed',
            $roll <= 86 => 'Unemployed',
            default => 'Further Studies',
        };

        $lastName = fake()->lastName();

        return [
            'student_id' => fake()->unique()->numerify('20######'),
            'last_name' => $lastName,
            'full_name' => fake()->firstName().' '.$lastName,
            'email' => fake()->unique()->safeEmail(),
            'course_id' => fake()->randomElement(Course::list()->modelKeys()),
            'year_graduated' => fake()->numberBetween(2019, 2023),
            'employment_status' => $status,
        ];
    }

    /**
     * Uploaded through Bulk Upload (has a personal link) and emailed.
     *
     * @param  array<string, mixed>  $invitation  Invitation columns to change, e.g. ['status' => 'failed'].
     */
    public function invited(array $invitation = []): static
    {
        return $this->has(GraduateInvitation::factory()->state($invitation), 'invitation');
    }

    /**
     * Uploaded but has not answered yet: only Student ID, Last Name and Email are known.
     *
     * @param  array<string, mixed>  $invitation  Invitation columns to change, e.g. ['status' => 'failed'].
     */
    public function notAnswered(array $invitation = []): static
    {
        return $this->invited($invitation)->state(fn (array $attributes) => [
            'full_name' => $attributes['last_name'],
            'course_id' => null,
            'year_graduated' => null,
            'employment_status' => null,
        ]);
    }

    /**
     * Has personal and contact details (graduate_profiles), like someone added
     * with the Add Graduate form or who answered the survey.
     *
     * @param  array<string, mixed>  $profile  Profile columns to change, e.g. ['gender' => 'Female'].
     */
    public function withProfile(array $profile = []): static
    {
        return $this->has(GraduateProfile::factory()->state($profile), 'profile');
    }

    /**
     * Completed the survey: realistic answers that match the graduate's course,
     * year and employment status, plus personal details. Keys and values are
     * the ones SurveyController accepts.
     */
    public function withSurvey(): static
    {
        return $this->withProfile()
            ->state(fn () => ['survey_completed_at' => now()->subDays(fake()->numberBetween(0, 90))])
            ->afterCreating(fn (Graduate $graduate) => self::saveAnswers($graduate, self::surveyAnswers(
                (string) $graduate->employment_status,
                (string) $graduate->course?->name,
                (int) $graduate->year_graduated,
            )));
    }

    /**
     * Has these survey answers (saved as their latest survey response).
     * It does not set survey_completed_at; pass it to create() when needed.
     *
     * @param  array<string, array<string, mixed>>  $answers  Answers keyed by step slug.
     * @param  list<string>|null  $changes  Survey parts changed in that submission.
     */
    public function withAnswers(array $answers, ?array $changes = null): static
    {
        return $this->afterCreating(fn (Graduate $graduate) => self::saveAnswers($graduate, $answers, $changes));
    }

    /**
     * @param  array<string, array<string, mixed>>  $answers
     * @param  list<string>|null  $changes
     */
    private static function saveAnswers(Graduate $graduate, array $answers, ?array $changes = null): void
    {
        $response = SurveyResponse::create([
            'graduate_id' => $graduate->id,
            'data' => $answers,
            'changes' => $changes,
            'submitted_at' => $graduate->survey_updated_at ?? $graduate->survey_completed_at ?? now(),
        ]);

        $graduate->forceFill(['survey_response_id' => $response->id])->save();
        $graduate->setRelation('surveyResponse', $response);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function surveyAnswers(string $status, string $course, int $year): array
    {
        $pick = fn (array $list, int $min = 1, int $max = 2) => fake()->randomElements($list, fake()->numberBetween($min, $max));

        $answers = [
            'general-information' => [
                'first_name' => fake()->firstName(),
                'middle_name' => null,
                'last_name' => fake()->lastName(),
                'email' => fake()->safeEmail(),
                'civil_status' => 'Single',
                'sex' => fake()->randomElement(['male', 'female']),
                'birth_date' => fake()->dateTimeBetween('-30 years', '-21 years')->format('Y-m-d'),
                'region' => 'Region I (Ilocos Region)',
                'province' => 'Pangasinan',
                'city' => 'City of Urdaneta',
                'barangay' => 'San Vicente',
                'house_no' => null,
                'mobile_primary' => '09'.fake()->numerify('#########'),
                'mobile_secondary' => null,
                'privacy' => true,
            ],
            'educational-background' => [
                'course' => $course,
                'year_graduated' => $year,
                'reasons_ug' => $pick([
                    'high_grades_course', 'good_grades_hs', 'parents_relatives', 'peer_influence',
                    'role_model', 'passion', 'immediate_employment', 'prestige',
                    'course_availability', 'career_advancement', 'affordable', 'compensation',
                    'abroad', 'no_choice',
                ], 1, 3),
                // About 1 in 5 went on to graduate studies (mostly for their career).
                'reasons_grad' => fake()->boolean(20) ? array_values(array_unique($pick([
                    'career_advancement', 'career_advancement', 'compensation',
                    'passion', 'prestige', 'immediate_employment',
                ], 1, 2))) : [],
            ],
            'trainings' => [],
        ];

        $answers['employment-data'] = match ($status) {
            'Employed', 'Self-employed' => self::employedAnswers($status === 'Self-employed'),
            'Further Studies' => [
                'employed' => 'no',
                'not_employed_reasons' => ['advance_study', ...$pick(['family_concern', 'no_opportunity'], 0, 1)],
            ],
            default => [
                'employed' => fake()->randomElement(['no', 'never']),
                'not_employed_reasons' => $pick(['family_concern', 'health', 'no_experience', 'no_opportunity', 'did_not_look']),
            ],
        };

        // A few typed "Other" reasons (so the report's Other answers list has data).
        if (($answers['employment-data']['employed'] ?? null) === 'never' && fake()->boolean(25)) {
            $answers['employment-data']['not_employed_reasons'][] = 'other';
            $answers['employment-data']['not_employed_other'] = fake()->randomElement([
                'Preparing for the board exam', 'preparing for the board exam', 'Helping in the family business', 'Waiting for a job offer',
            ]);
        }

        if (($answers['employment-data']['employed'] ?? null) === 'yes') {
            $answers['first-current-job'] = self::jobAnswers($answers['employment-data']);
        }

        $answers['need-help'] = ['help_needed' => fake()->randomElement([
            'Job fair announcements from the college would help.',
            'Tips for technical interviews and coding tests.',
            'Help building a portfolio and resume.',
            'More information about government job openings.',
            'Connections with companies hiring fresh graduates.',
        ])];
        $answers['referral-submit'] = ['classmates' => null, 'certify' => true];

        return $answers;
    }

    /**
     * @return array<string, mixed>
     */
    private static function employedAnswers(bool $selfEmployed): array
    {
        // A few typed "Other" sectors (so the report's Other answers list has data).
        $otherSector = ! $selfEmployed && fake()->boolean(8)
            ? fake()->randomElement(['NGO', 'ngo', 'Cooperative', 'Church organization'])
            : null;

        return [
            'employed' => 'yes',
            'employment_status' => $selfEmployed ? 'self_employed' : fake()->randomElement(['regular', 'regular', 'temporary', 'casual', 'contractual']),
            'employment_sector' => $selfEmployed ? 'entrepreneurial' : ($otherSector !== null ? 'other' : fake()->randomElement(['private', 'private', 'government'])),
            'employment_sector_other' => $otherSector,
            'self_employed_skills' => $selfEmployed ? 'Web development' : null,
            'present_occupation' => fake()->randomElement(['Web Developer', 'IT Support', 'Librarian', 'Data Encoder', 'Programmer']),
            'business_line' => fake()->randomElement(['Information Technology', 'Education', 'Financial Intermediation', 'Public Administration and Defense; Compulsory, Social Security', 'Wholesale and Retail Trade, repair of motor vehicles, motorcycles and personal and household goods']),
            'work_line' => fake()->randomElement(['Software Developer', 'Web Developer', 'Help Desk/Support Specialist', 'Librarian', 'Data Analyst']),
            'place_of_work' => fake()->boolean(85) ? 'local' : 'abroad',
            'first_job' => fake()->boolean(70) ? 'yes' : 'no',
        ];
    }

    /**
     * @param  array<string, mixed>  $employment
     * @return array<string, mixed>
     */
    private static function jobAnswers(array $employment): array
    {
        $related = fake()->boolean(72) ? 'yes' : 'no';

        // A few typed "Other" answers (so the report's Other answers lists have data).
        $howFoundOther = fake()->boolean(12)
            ? fake()->randomElement(['Facebook job post', 'facebook job post', 'JobStreet', 'Referral from my OJT company'])
            : null;
        $competencyOther = $related === 'yes' && fake()->boolean(12)
            ? fake()->randomElement(['Customer service skills', 'Time management', 'Graphic design'])
            : null;

        if ($employment['first_job'] === 'no') {
            return [
                'current_related' => $related,
                'current_reasons' => [fake()->randomElement(['salaries', 'career_challenge', 'special_skills', 'proximity'])],
                'current_stay' => fake()->randomElement(['Less than 6 months', '6 months to less than 1 year', '1 year to less than 2 years']),
                'current_level' => fake()->randomElement(['Rank or Clerical', 'Professional, Technical or Supervisory']),
                'current_sector' => $employment['employment_sector'],
                'current_earning' => fake()->randomElement(['P10,000 to less than P15,000', 'P15,000 to less than P20,000', 'P20,000 to less than P25,000']),
            ];
        }

        return [
            'first_related' => $related,
            'first_reasons' => [fake()->randomElement(['salaries', 'career_challenge', 'special_skills', 'proximity'])],
            'first_time_to_land' => fake()->randomElement([
                'Within 3 months', 'Within 3 months', '4 to 6 months', '4 to 6 months',
                '7 to 9 months', '10 to 12 months', 'More than 12 months',
            ]),
            'first_level' => fake()->randomElement(['Rank or Clerical', 'Professional, Technical or Supervisory']),
            'first_sector' => $employment['employment_sector'],
            'first_sector_other' => $employment['employment_sector_other'] ?? null,
            'first_how_found' => $howFoundOther !== null ? 'other' : fake()->randomElement([
                'Response to an advertisement', 'As walk-in applicant', 'Recommended by someone',
                'Information from friends', 'Job Fair or Public Employment Service Office (PESO)',
            ]),
            'first_how_found_other' => $howFoundOther,
            'first_earning' => fake()->randomElement([
                'P5,000 to less than P10,000', 'P10,000 to less than P15,000',
                'P15,000 to less than P20,000', 'P20,000 to less than P25,000', 'P25,000 and above',
            ]),
            'curriculum_relevant' => fake()->boolean(80) ? 'yes' : 'no',
            'competencies' => $related === 'yes'
                ? [
                    ...fake()->randomElements(['communication', 'human_relations', 'entrepreneurial', 'it', 'problem_solving', 'critical_thinking'], fake()->numberBetween(1, 3)),
                    ...($competencyOther !== null ? ['other'] : []),
                ]
                : [],
            'competencies_other' => $competencyOther,
            'curriculum_suggestions' => $related === 'no'
                ? fake()->randomElement(['More hands-on projects with real clients.', 'Add cloud and DevOps topics.', 'More internship hours.'])
                : null,
        ];
    }
}
