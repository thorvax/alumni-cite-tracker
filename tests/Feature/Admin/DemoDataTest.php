<?php

use App\Models\Graduate;
use App\Models\SurveyResponse;
use App\Models\User;
use App\Support\DemoData;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = User::factory()->create();
});

it('adds one set of demo graduates from Settings without emailing anyone', function () {
    Queue::fake();

    $this->actingAs($this->admin)
        ->from('/settings/system')
        ->post('/settings/system/demo-data')
        ->assertRedirect('/settings/system')
        ->assertSessionHas('status');

    expect(DemoData::count())->toBe(DemoData::SIZE)
        ->and(Graduate::query()->where('is_demo', false)->count())->toBe(0)
        ->and(Graduate::query()->whereNotNull('survey_completed_at')->count())->toBeGreaterThan(0);

    Queue::assertNothingPushed();
});

it('does not add a second set while demo data is there', function () {
    DemoData::add();

    $this->actingAs($this->admin)->post('/settings/system/demo-data')->assertSessionHas('status');

    expect(DemoData::count())->toBe(DemoData::SIZE);
});

it('deletes only the demo graduates and their answers', function () {
    $real = Graduate::factory()->withSurvey()->create();
    DemoData::add();

    $this->actingAs($this->admin)
        ->delete('/settings/system/demo-data')
        ->assertSessionHas('status');

    expect(DemoData::count())->toBe(0)
        ->and(Graduate::query()->pluck('id')->all())->toBe([$real->id])
        ->and(SurveyResponse::query()->where('graduate_id', '!=', $real->id)->count())->toBe(0);
});

it('shows the demo count on Settings and a warning on Reports', function () {
    DemoData::add();

    $this->actingAs($this->admin)
        ->get('/settings/system')
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/settings')
            ->where('demo.count', DemoData::SIZE));

    $this->actingAs($this->admin)
        ->get('/reports')
        ->assertInertia(fn (Assert $page) => $page->where('demoCount', DemoData::SIZE));
});

it('only lets admins add or delete demo data', function () {
    $this->post('/settings/system/demo-data')->assertRedirect('/login');
    $this->delete('/settings/system/demo-data')->assertRedirect('/login');

    expect(DemoData::count())->toBe(0);
});
