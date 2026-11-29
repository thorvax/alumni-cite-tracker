<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The personal and contact details that move out of graduates. */
    private const COLUMNS = ['birth_date', 'gender', 'civil_status', 'contact_number', 'current_address', 'region', 'province', 'city'];

    /**
     * Personal and contact details move into their own 1:1 table. Graduates
     * from the bulk upload have none until they answer, so a profile row only
     * exists for graduates who have at least one of these details.
     */
    public function up(): void
    {
        Schema::create('graduate_profiles', function (Blueprint $table) {
            $table->id();
            // One profile per graduate; it is deleted with the graduate.
            $table->foreignId('graduate_id')->unique()->constrained()->cascadeOnDelete();
            $table->date('birth_date')->nullable();
            $table->string('gender')->nullable();
            $table->string('civil_status')->nullable();
            $table->string('contact_number')->nullable();
            $table->string('current_address')->nullable();
            $table->string('region')->nullable();
            $table->string('province')->nullable();
            $table->string('city')->nullable();
            $table->timestamps();
        });

        DB::table('graduate_profiles')->insertUsing(
            ['graduate_id', ...self::COLUMNS, 'created_at', 'updated_at'],
            DB::table('graduates')
                ->where(function ($q) {
                    foreach (self::COLUMNS as $column) {
                        $q->orWhereNotNull($column);
                    }
                })
                ->select(['id', ...self::COLUMNS, 'created_at', 'updated_at']),
        );

        Schema::table('graduates', function (Blueprint $table) {
            $table->dropColumn(self::COLUMNS);
        });
    }

    public function down(): void
    {
        Schema::table('graduates', function (Blueprint $table) {
            $table->date('birth_date')->nullable();
            $table->string('gender')->nullable();
            $table->string('civil_status')->nullable();
            $table->string('contact_number')->nullable();
            $table->string('current_address')->nullable();
            $table->string('region')->nullable();
            $table->string('province')->nullable();
            $table->string('city')->nullable();
        });

        foreach (DB::table('graduate_profiles')->get() as $profile) {
            DB::table('graduates')->where('id', $profile->graduate_id)
                ->update(collect(self::COLUMNS)->mapWithKeys(fn (string $c) => [$c => $profile->{$c}])->all());
        }

        Schema::dropIfExists('graduate_profiles');
    }
};
