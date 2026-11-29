<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The CITE courses. Each name is stored once here instead of in every graduate row. */
    private const COURSES = [
        ['code' => 'ACT', 'name' => 'Associate in Computer Technology'],
        ['code' => 'BLIS', 'name' => 'Bachelor of Library in Information Science'],
        ['code' => 'BSIT', 'name' => 'Bachelor of Science in Information and Technology'],
    ];

    public function up(): void
    {
        // Stop before changing anything if a graduate has a course that is not in the list.
        $unknown = DB::table('graduates')
            ->whereNotNull('course')
            ->whereNotIn('course', array_column(self::COURSES, 'name'))
            ->distinct()
            ->pluck('course');

        if ($unknown->isNotEmpty()) {
            throw new RuntimeException(
                'Some graduates have a course that is not ACT, BLIS or BSIT: "'.$unknown->implode('", "').'". '
                .'Fix them in Graduates > Edit, then run "php artisan migrate" again.'
            );
        }

        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name')->unique();
            $table->timestamps();
        });

        DB::table('courses')->insert(array_map(
            fn (array $course) => $course + ['created_at' => now(), 'updated_at' => now()],
            self::COURSES,
        ));

        Schema::table('graduates', function (Blueprint $table) {
            // A course that graduates still use cannot be deleted.
            $table->foreignId('course_id')->nullable()->after('city')->constrained()->restrictOnDelete();
        });

        // Copy each graduate's course name into course_id, then remove the old text column.
        DB::table('graduates')->whereNotNull('course')->update([
            'course_id' => DB::raw('(select id from courses where courses.name = graduates.course)'),
        ]);

        Schema::table('graduates', function (Blueprint $table) {
            $table->dropColumn('course');
        });
    }

    public function down(): void
    {
        Schema::table('graduates', function (Blueprint $table) {
            $table->string('course')->nullable()->after('city');
        });

        DB::table('graduates')->whereNotNull('course_id')->update([
            'course' => DB::raw('(select name from courses where courses.id = graduates.course_id)'),
        ]);

        Schema::table('graduates', function (Blueprint $table) {
            $table->dropConstrainedForeignId('course_id');
        });

        Schema::dropIfExists('courses');
    }
};
