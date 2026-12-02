<?php

namespace App\Support;

use App\Models\Graduate;
use App\Models\SurveyResponse;
use Database\Seeders\DemoGraduatesSeeder;
use Illuminate\Support\Facades\DB;

/**
 * Sample graduates for demonstrations (all marked is_demo = true), so every
 * dashboard number and report chart has data. Real graduates are never
 * touched, and demo graduates are never emailed.
 *
 * Used by Settings > Demo Data and by `php artisan cite:delete-demo`.
 */
class DemoData
{
    /** How many graduates one "Add demo data" makes (see DemoGraduatesSeeder). */
    public const SIZE = 250;

    public static function count(): int
    {
        return Graduate::query()->where('is_demo', true)->count();
    }

    /** Adds one set of demo graduates (all or nothing). */
    public static function add(): int
    {
        DB::transaction(fn () => (new DemoGraduatesSeeder)->run());

        return self::count();
    }

    /** Deletes every demo graduate with their survey answers; returns how many. */
    public static function delete(): int
    {
        $demo = Graduate::query()->where('is_demo', true);
        $count = $demo->count();

        DB::transaction(function () use ($demo) {
            // Their survey answers too (survey_responses would otherwise stay behind
            // without a graduate). Profiles and invitations are deleted with them.
            SurveyResponse::query()->whereIn('graduate_id', (clone $demo)->select('id'))->delete();
            $demo->delete();
        });

        return $count;
    }
}
