<?php

use App\Models\Graduate;
use App\Models\GraduateInvitation;
use Illuminate\Database\QueryException;

it('gives a survey link once and never changes it', function () {
    $graduate = Graduate::factory()->create();
    expect($graduate->invitation)->toBeNull();

    $first = $graduate->giveSurveyLink();
    $again = $graduate->fresh()->giveSurveyLink();

    expect($first->status)->toBe('pending')
        ->and($first->token)->toHaveLength(48)
        ->and($again->id)->toBe($first->id)
        ->and($again->token)->toBe($first->token)
        ->and(GraduateInvitation::count())->toBe(1);
});

it('allows only one invitation per graduate', function () {
    $graduate = Graduate::factory()->invited()->create();

    expect(fn () => $graduate->invitation()->create(['token' => GraduateInvitation::newToken()]))
        ->toThrow(QueryException::class);
});

it('deletes the invitation together with the graduate', function () {
    $graduate = Graduate::factory()->invited()->create();

    $graduate->delete();

    expect(GraduateInvitation::count())->toBe(0);
});

it('never puts the token in a graduate converted to an array or JSON', function () {
    $graduate = Graduate::factory()->invited()->create();

    expect(json_encode($graduate->fresh()))->not->toContain($graduate->invitation->token);
});
