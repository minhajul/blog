<?php

declare(strict_types=1);

use App\Enums\SiteSection;
use App\Models\Experience;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lists experiences as a timeline with their periods', function () {
    Experience::factory()->create(['title' => 'Oldest role', 'start_date' => '2015-01-01', 'end_date' => '2017-01-01']);
    Experience::factory()->current()->create(['title' => 'Current role', 'start_date' => '2023-01-10']);
    Experience::factory()->create(['title' => 'Newest past role', 'start_date' => '2019-03-01', 'end_date' => '2022-08-01']);

    $this->get(route('experiences'))
        ->assertOk()
        ->assertSeeTextInOrder([
            'Jan 2023 — Present',
            'Current role',
            'Mar 2019 — Aug 2022',
            'Newest past role',
            'Jan 2015 — Jan 2017',
            'Oldest role',
        ]);
});

it('returns 404 when the experiences section is hidden', function () {
    Setting::factory()->hiddenSection(SiteSection::EXPERIENCES)->create();

    $this->get(route('experiences'))
        ->assertNotFound();
});
