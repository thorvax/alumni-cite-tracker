<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The barangay gets its own column (picked from the PSGC list, like the
     * region, province and city). It is filled from each graduate's latest
     * survey answers, where survey step A already asked for it.
     */
    public function up(): void
    {
        Schema::table('graduate_profiles', function (Blueprint $table) {
            $table->string('barangay')->nullable()->after('city');
        });

        $graduates = DB::table('graduates')
            ->join('graduate_profiles', 'graduate_profiles.graduate_id', '=', 'graduates.id')
            ->join('survey_responses', 'survey_responses.id', '=', 'graduates.survey_response_id')
            ->get(['graduate_profiles.id as profile_id', 'survey_responses.data']);

        foreach ($graduates as $row) {
            $barangay = json_decode((string) $row->data, true)['general-information']['barangay'] ?? null;

            if (is_string($barangay) && trim($barangay) !== '') {
                DB::table('graduate_profiles')->where('id', $row->profile_id)->update(['barangay' => trim($barangay)]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('graduate_profiles', function (Blueprint $table) {
            $table->dropColumn('barangay');
        });
    }
};
