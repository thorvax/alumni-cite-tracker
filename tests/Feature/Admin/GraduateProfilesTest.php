<?php

use App\Models\Graduate;
use App\Models\GraduateProfile;
use App\Models\User;

it('saves the personal details of a graduate added by hand in graduate_profiles', function () {
    $this->actingAs(User::factory()->create())->post('/graduates', [
        'student_id' => '20244012',
        'last_name' => 'Santos',
        'full_name' => 'Maria Santos',
        'birth_date' => '2001-01-15',
        'gender' => 'Female',
        'civil_status' => 'Single',
        'email' => 'maria@example.com',
        'region' => 'Region I (Ilocos Region)',
        'province' => 'Pangasinan',
        'city' => 'City of Urdaneta',
        'barangay' => 'Anonas',
    ])->assertRedirect();

    $graduate = Graduate::sole();

    expect($graduate->profile?->gender)->toBe('Female')
        ->and($graduate->profile?->birth_date?->format('Y-m-d'))->toBe('2001-01-15')
        ->and($graduate->profile?->city)->toBe('City of Urdaneta')
        ->and($graduate->profile?->barangay)->toBe('Anonas');
});

it('does not make an empty profile for someone without details', function () {
    $graduate = Graduate::factory()->notAnswered()->create();

    $graduate->saveProfile(['gender' => null, 'city' => '']);

    expect(GraduateProfile::count())->toBe(0);
});

it('updates the same profile instead of adding a second one', function () {
    $graduate = Graduate::factory()->withProfile(['city' => 'Dagupan City'])->create();

    $graduate->saveProfile(['city' => 'City of Urdaneta']);

    expect(GraduateProfile::count())->toBe(1)
        ->and($graduate->fresh()->profile?->city)->toBe('City of Urdaneta');
});

it('deletes the profile together with the graduate', function () {
    $graduate = Graduate::factory()->withProfile()->create();

    $graduate->delete();

    expect(GraduateProfile::count())->toBe(0);
});
