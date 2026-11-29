<?php

use App\Models\Course;
use App\Models\Graduate;
use Illuminate\Database\QueryException;

it('has the three CITE courses from the migration', function () {
    expect(Course::codes())->toBe([
        'Associate in Computer Technology' => 'ACT',
        'Bachelor of Library in Information Science' => 'BLIS',
        'Bachelor of Science in Information and Technology' => 'BSIT',
    ]);
});

it('finds a course by its code or full name, ignoring case', function () {
    $bsit = Course::query()->where('code', 'BSIT')->sole();

    expect(Course::idFor('bsit'))->toBe($bsit->id)
        ->and(Course::idFor('Bachelor of Science in Information and Technology'))->toBe($bsit->id)
        ->and(Course::idFor('Nursing'))->toBeNull()
        ->and(Course::idFor(''))->toBeNull();
});

it('links a graduate to their course', function () {
    $graduate = Graduate::factory()->create(['course_id' => Course::idFor('BLIS')]);

    expect($graduate->refresh()->course?->name)->toBe('Bachelor of Library in Information Science')
        ->and($graduate->courseCode())->toBe('BLIS');
});

it('does not delete a course that graduates still use', function () {
    $graduate = Graduate::factory()->create(['course_id' => Course::idFor('ACT')]);

    expect(fn () => Course::query()->whereKey($graduate->course_id)->delete())->toThrow(QueryException::class);
});
