<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\GraduateProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A graduate's personal and contact details (from Add/Edit Graduate or survey
 * step A). Only graduates who have such details have a profile.
 *
 * @property int $id
 * @property int $graduate_id
 * @property CarbonImmutable|null $birth_date
 * @property string|null $gender
 * @property string|null $civil_status
 * @property string|null $contact_number
 * @property string|null $current_address
 * @property string|null $region
 * @property string|null $province
 * @property string|null $city
 * @property string|null $barangay
 */
class GraduateProfile extends Model
{
    /** @use HasFactory<GraduateProfileFactory> */
    use HasFactory;

    /** The profile columns (also the names used by the forms). */
    public const FIELDS = ['birth_date', 'gender', 'civil_status', 'contact_number', 'current_address', 'region', 'province', 'city', 'barangay'];

    protected $fillable = self::FIELDS;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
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
