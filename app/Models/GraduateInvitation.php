<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\GraduateInvitationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A graduate's personal survey link (/survey/start/{token}) and the tracking of
 * its emails: invitation status, survey reminders and "please update" reminders.
 * Only graduates who were given a link have one.
 *
 * @property int $id
 * @property int $graduate_id
 * @property string $token
 * @property string|null $status pending, queued, sent or failed
 * @property CarbonImmutable|null $sent_at
 * @property string|null $error
 * @property int $reminder_count
 * @property CarbonImmutable|null $last_reminded_at
 * @property CarbonImmutable|null $last_update_reminder_at
 */
class GraduateInvitation extends Model
{
    /** @use HasFactory<GraduateInvitationFactory> */
    use HasFactory;

    protected $fillable = [
        'token',
        'status',
        'sent_at',
        'error',
        'reminder_count',
        'last_reminded_at',
        'last_update_reminder_at',
    ];

    /** The token is a secret: never send it to the browser by accident. */
    protected $hidden = ['token'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'last_reminded_at' => 'datetime',
            'last_update_reminder_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Graduate, $this>
     */
    public function graduate(): BelongsTo
    {
        return $this->belongsTo(Graduate::class);
    }

    /** A new random token for a personal survey link. */
    public static function newToken(): string
    {
        return Str::random(48);
    }
}
