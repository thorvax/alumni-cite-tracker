<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A CITE course (ACT, BLIS, BSIT). The rows are added by the
 * create_courses_table migration.
 *
 * @property int $id
 * @property string $code Short code, e.g. BSIT.
 * @property string $name Full name, e.g. Bachelor of Science in Information and Technology.
 */
class Course extends Model
{
    protected $fillable = ['code', 'name'];

    /**
     * @return HasMany<Graduate, $this>
     */
    public function graduates(): HasMany
    {
        return $this->hasMany(Graduate::class);
    }

    /**
     * Every course, read from the database once per request.
     *
     * @return Collection<int, self>
     */
    public static function list(): Collection
    {
        return once(fn () => self::query()->orderBy('id')->get());
    }

    /**
     * Full name => code, e.g. ['Associate in Computer Technology' => 'ACT', ...].
     *
     * @return array<string, string>
     */
    public static function codes(): array
    {
        return self::list()->pluck('code', 'name')->all();
    }

    /**
     * Finds a course by its code ("bsit") or full name, ignoring upper/lower case.
     */
    public static function findByNameOrCode(?string $value): ?self
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        return self::list()->first(
            fn (self $course) => strcasecmp($value, $course->code) === 0 || strcasecmp($value, $course->name) === 0,
        );
    }

    /** The id for a code or full name, or null when it is empty or unknown. */
    public static function idFor(?string $value): ?int
    {
        return self::findByNameOrCode($value)?->id;
    }
}
