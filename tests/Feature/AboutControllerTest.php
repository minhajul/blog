<?php

declare(strict_types=1);

use App\Enums\SiteSection;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders about page successfully', function () {
    User::factory()->create();

    $this->get(route('about'))
        ->assertOk()
        ->assertViewHasAll(['user', 'skills']);
});

it('displays the static headline', function () {
    User::factory()->create();

    $this->get(route('about'))
        ->assertSee('Hello, I am Minhaj')
        ->assertSee('Full Stack Software Engineer');
});

it('displays job title', function () {
    User::factory()->create();

    $this->get(route('about'))
        ->assertOk()
        ->assertSee('Software Engineer')
        ->assertSee('Technical Architect');
});

it('displays skills sections', function () {
    User::factory()->create();

    $this->get(route('about'))
        ->assertOk()
        ->assertSeeText('Skills & expertise');
});

it('displays user bio', function () {
    $user = User::factory()->create();

    $this->get(route('about'))
        ->assertOk()
        ->assertSee($user->bio, false);
});

it('returns 200 and renders with user present', function () {
    User::factory()->create();

    $this->get(route('about'))
        ->assertOk()
        ->assertViewHasAll(['user', 'skills']);
});

it('renders without a bio or portrait when there is no user', function () {
    $this->get(route('about'))
        ->assertOk()
        ->assertSee('Hello, I am Minhaj')
        ->assertDontSee('Portrait of');
});

it('hides only the skills when the skills section is hidden', function () {
    Setting::factory()->hiddenSection(SiteSection::SKILLS)->create();

    $this->get(route('about'))
        ->assertOk()
        ->assertSee('Hello, I am Minhaj')
        ->assertDontSeeText('Skills & expertise');
});
