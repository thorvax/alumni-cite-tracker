<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * "How long did it take you to land your first job?" now uses the periods of
 * the CHED tracer summary (3 / 6 / 9 / 12 / beyond 12 months). Saved answers
 * are moved to the new choices. The old "1 to 6 months" and "7 to 11 months"
 * cannot be split exactly, so they go to the later period (6 and 12 months).
 * Answers typed under "Other" are left as they are.
 */
return new class extends Migration
{
    private const NEW_CHOICE = [
        'Less than a month' => 'Within 3 months',
        '1 to 6 months' => '4 to 6 months',
        '7 to 11 months' => '10 to 12 months',
        '1 year to less than 2 years' => 'More than 12 months',
        '2 years to less than 3 years' => 'More than 12 months',
        '3 years to less than 4 years' => 'More than 12 months',
    ];

    public function up(): void
    {
        DB::table('survey_responses')->orderBy('id')->chunkById(200, function ($rows) {
            foreach ($rows as $row) {
                $data = json_decode((string) $row->data, true);
                $old = $data['first-current-job']['first_time_to_land'] ?? null;

                if (! is_string($old) || ! isset(self::NEW_CHOICE[$old])) {
                    continue;
                }

                $data['first-current-job']['first_time_to_land'] = self::NEW_CHOICE[$old];

                DB::table('survey_responses')->where('id', $row->id)->update(['data' => json_encode($data)]);
            }
        });
    }

    /** The old choices cannot be recovered exactly (several became one), so this is left as is. */
    public function down(): void {}
};
