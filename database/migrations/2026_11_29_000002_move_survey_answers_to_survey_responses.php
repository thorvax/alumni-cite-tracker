<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * graduates.survey was a copy of the graduate's latest survey response, so
     * it is removed: the answers are read from survey_responses through
     * graduates.survey_response_id. graduates.survey_changes describes one
     * submission, so it moves to survey_responses.changes.
     */
    public function up(): void
    {
        $graduates = DB::table('graduates')
            ->where(fn ($q) => $q->whereNotNull('survey')->orWhereNotNull('survey_changes'))
            ->get(['id', 'survey', 'survey_changes', 'survey_response_id', 'survey_completed_at', 'survey_updated_at', 'created_at']);

        // Stop before changing anything if a copy is different from the response it points to.
        foreach ($graduates as $graduate) {
            $response = $graduate->survey_response_id !== null
                ? DB::table('survey_responses')->where('id', $graduate->survey_response_id)->value('data')
                : null;

            if ($graduate->survey === null || ($response !== null && json_decode($response, true) != json_decode($graduate->survey, true))) {
                throw new RuntimeException("Graduate #{$graduate->id}: the saved answers do not match their latest survey response. Check it before migrating.");
            }
        }

        Schema::table('survey_responses', function (Blueprint $table) {
            // Survey parts changed in this submission ([] = no changes, null = first answer).
            $table->json('changes')->nullable()->after('data');
        });

        foreach ($graduates as $graduate) {
            if ($graduate->survey_response_id === null || ! DB::table('survey_responses')->where('id', $graduate->survey_response_id)->exists()) {
                // Answers without a response row (e.g. demo data): keep them as a response.
                $responseId = DB::table('survey_responses')->insertGetId([
                    'graduate_id' => $graduate->id,
                    'data' => $graduate->survey,
                    'changes' => $graduate->survey_changes,
                    'submitted_at' => $graduate->survey_updated_at ?? $graduate->survey_completed_at ?? $graduate->created_at,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('graduates')->where('id', $graduate->id)->update(['survey_response_id' => $responseId]);

                continue;
            }

            DB::table('survey_responses')->where('id', $graduate->survey_response_id)->update(['changes' => $graduate->survey_changes]);
        }

        Schema::table('graduates', function (Blueprint $table) {
            $table->dropColumn(['survey', 'survey_changes']);
        });
    }

    public function down(): void
    {
        Schema::table('graduates', function (Blueprint $table) {
            $table->json('survey')->nullable();
            $table->json('survey_changes')->nullable();
        });

        foreach (DB::table('graduates')->whereNotNull('survey_response_id')->get(['id', 'survey_response_id', 'survey_completed_at']) as $graduate) {
            $response = DB::table('survey_responses')->where('id', $graduate->survey_response_id)->first(['data', 'changes']);

            if ($response !== null && $graduate->survey_completed_at !== null) {
                DB::table('graduates')->where('id', $graduate->id)->update(['survey' => $response->data, 'survey_changes' => $response->changes]);
            }
        }

        Schema::table('survey_responses', function (Blueprint $table) {
            $table->dropColumn('changes');
        });
    }
};
