<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One survey submission (first answer or an update), kept for the update
 * history. The graduate's latest one is graduates.survey_response_id.
 *
 * @property int $id
 * @property int|null $graduate_id
 * @property array<string, array<string, mixed>> $data Answers keyed by step slug.
 * @property list<string>|null $changes Survey parts changed in this submission ([] = no changes, null = first answer).
 * @property Carbon|null $submitted_at
 */
class SurveyResponse extends Model
{
    protected $fillable = [
        'graduate_id',
        'data',
        'changes',
        'submitted_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data' => 'array',
            'changes' => 'array',
            'submitted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Graduate, $this>
     */
    public function graduate(): BelongsTo
    {
        return $this->belongsTo(Graduate::class);
    }
}
