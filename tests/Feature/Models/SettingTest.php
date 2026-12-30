<?php

declare(strict_types=1);

use App\Enums\SiteSection;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('links to every section in the menu by default', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee(route('experiences'))
        ->assertSee(route('projects'));
});

it('removes only the hidden section from the menu', function (SiteSection $hidden, string $hiddenRoute, string $visibleRoute) {
    Setting::factory()->hiddenSection($hidden)->create();

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee(route($hiddenRoute))
        ->assertSee(route($visibleRoute));
})->with([
    'experiences' => [SiteSection::EXPERIENCES, 'experiences', 'projects'],
    'projects' => [SiteSection::PROJECTS, 'projects', 'experiences'],
]);

it('shows every section when the settings table is missing', function () {
    Schema::drop('settings');

    $this->get(route('home'))
        ->assertOk()
        ->assertSee(route('experiences'))
        ->assertSee(route('projects'));
});
