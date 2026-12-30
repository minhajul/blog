<?php

declare(strict_types=1);

use App\Enums\SiteSection;
use App\Livewire\Dashboard\SiteSections;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('starts with the current visibility of each section', function () {
    Setting::factory()->hiddenSection(SiteSection::SKILLS)->create();

    Livewire::test(SiteSections::class)
        ->assertSet('visibility', ['experiences' => true, 'projects' => true, 'skills' => false]);
});

test('switches a section off and confirms with a toast', function () {
    Livewire::test(SiteSections::class)
        ->set('visibility.projects', false)
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('site-sections-updated', fn (string $event, array $params): bool => $params['visibility'] === ['experiences' => true, 'projects' => false, 'skills' => true])
        ->assertDispatched('show-message', message: 'Site sections updated.', type: 'success');

    expect(Setting::sectionVisibility())->toBe(['experiences' => true, 'projects' => false, 'skills' => true]);
});

test('switches a hidden section back on', function () {
    Setting::factory()->hiddenSection(SiteSection::PROJECTS)->create();

    Livewire::test(SiteSections::class)
        ->set('visibility.projects', true)
        ->call('save')
        ->assertHasNoErrors();

    expect(Setting::isSectionEnabled(SiteSection::PROJECTS))->toBeTrue();
});

test('rejects unknown sections without saving', function () {
    Livewire::test(SiteSections::class)
        ->set('visibility.contact', false)
        ->call('save')
        ->assertHasErrors('visibility')
        ->assertNotDispatched('show-message');

    $this->assertDatabaseEmpty('settings');
});

test('keeps a section hidden when it was switched off after the form loaded', function () {
    $component = Livewire::test(SiteSections::class);
    Setting::factory()->hiddenSection(SiteSection::PROJECTS)->create();

    $component->set('visibility.skills', false)
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('visibility', ['experiences' => true, 'projects' => false, 'skills' => false]);

    expect(Setting::sectionVisibility())->toBe(['experiences' => true, 'projects' => false, 'skills' => false]);
});

test('fails instead of showing every switch on when settings cannot be read', function () {
    Schema::drop('settings');

    Livewire::test(SiteSections::class);
})->throws(Exception::class, 'settings');
