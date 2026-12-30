<?php

declare(strict_types=1);

use App\Enums\SiteSection;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('project page is visible', function () {
    $this->get(route('projects'))
        ->assertOk();
});

it('returns 404 when the projects section is hidden', function () {
    Setting::factory()->hiddenSection(SiteSection::PROJECTS)->create();

    $this->get(route('projects'))
        ->assertNotFound();
});
