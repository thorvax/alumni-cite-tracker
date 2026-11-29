<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Old graduates column => new graduate_invitations column. */
    private const COLUMNS = [
        'invite_token' => 'token',
        'invite_status' => 'status',
        'invite_sent_at' => 'sent_at',
        'invite_error' => 'error',
        'reminder_count' => 'reminder_count',
        'last_reminded_at' => 'last_reminded_at',
        'last_update_reminder_at' => 'last_update_reminder_at',
    ];

    /**
     * The personal survey link and its email/reminder tracking move out of
     * graduates into their own table: one row per graduate who has a link.
     */
    public function up(): void
    {
        // Stop before changing anything if reminder data exists without a link (it would be lost).
        $orphans = DB::table('graduates')
            ->whereNull('invite_token')
            ->where(fn ($q) => $q->whereNotNull('invite_status')->orWhereNotNull('invite_sent_at')
                ->orWhereNotNull('invite_error')->orWhere('reminder_count', '>', 0)
                ->orWhereNotNull('last_reminded_at')->orWhereNotNull('last_update_reminder_at'))
            ->count();

        if ($orphans > 0) {
            throw new RuntimeException("{$orphans} graduate(s) have invitation or reminder data but no survey link. Check them before migrating.");
        }

        Schema::create('graduate_invitations', function (Blueprint $table) {
            $table->id();
            // One invitation per graduate; it is deleted with the graduate.
            $table->foreignId('graduate_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('token', 64)->unique(); // the secret part of /survey/start/{token}
            $table->string('status')->nullable()->index(); // pending, queued, sent or failed
            $table->timestamp('sent_at')->nullable();
            $table->text('error')->nullable();
            $table->unsignedSmallInteger('reminder_count')->default(0);
            $table->timestamp('last_reminded_at')->nullable();
            $table->timestamp('last_update_reminder_at')->nullable();
            $table->timestamps();
        });

        DB::table('graduate_invitations')->insertUsing(
            ['graduate_id', ...array_values(self::COLUMNS), 'created_at', 'updated_at'],
            DB::table('graduates')
                ->whereNotNull('invite_token')
                ->select(['id', ...array_keys(self::COLUMNS), 'created_at', 'updated_at']),
        );

        Schema::table('graduates', function (Blueprint $table) {
            $table->dropUnique(['invite_token']);
            $table->dropIndex(['invite_status']);
            $table->dropColumn(array_keys(self::COLUMNS));
        });
    }

    public function down(): void
    {
        Schema::table('graduates', function (Blueprint $table) {
            $table->string('invite_token', 64)->nullable()->unique();
            $table->string('invite_status')->nullable()->index();
            $table->timestamp('invite_sent_at')->nullable();
            $table->text('invite_error')->nullable();
            $table->unsignedSmallInteger('reminder_count')->default(0);
            $table->timestamp('last_reminded_at')->nullable();
            $table->timestamp('last_update_reminder_at')->nullable();
        });

        foreach (self::COLUMNS as $old => $new) {
            DB::table('graduates')->update([
                $old => DB::raw("coalesce((select {$new} from graduate_invitations where graduate_invitations.graduate_id = graduates.id), "
                    .($old === 'reminder_count' ? '0' : 'null').')'),
            ]);
        }

        Schema::dropIfExists('graduate_invitations');
    }
};
