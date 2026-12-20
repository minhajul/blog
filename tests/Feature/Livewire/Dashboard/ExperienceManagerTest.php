<?php

declare(strict_types=1);

use App\Livewire\Dashboard\ExperienceManager;
use App\Models\Experience;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

describe('timeline', function () {
    test('lists the current role first, then the rest newest first', function () {
        Experience::factory()->create(['title' => 'Oldest role', 'start_date' => '2015-01-01', 'end_date' => '2017-01-01']);
        Experience::factory()->create(['title' => 'Middle role', 'start_date' => '2019-01-01', 'end_date' => '2021-01-01']);
        Experience::factory()->current()->create(['title' => 'Current role', 'start_date' => '2017-06-01']);
        Experience::factory()->create(['title' => 'Newest past role', 'start_date' => '2021-02-01', 'end_date' => '2022-01-01']);

        Livewire::test(ExperienceManager::class)
            ->assertViewHas('experiences', fn ($experiences) => $experiences->pluck('title')->all() === [
                'Current role',
                'Newest past role',
                'Middle role',
                'Oldest role',
            ])
            ->assertSeeInOrder(['Current role', 'Newest past role', 'Middle role', 'Oldest role']);
    });

    test('shows the date range and how long a current role has lasted', function () {
        $this->travelTo('2025-04-15');
        Experience::factory()->current()->create(['start_date' => '2023-01-10']);

        Livewire::test(ExperienceManager::class)
            ->assertSeeText('Jan 2023 — Present · 2 yrs 3 mos')
            ->assertSee('Current');
    });

    test('shows the date range and length of a past role', function () {
        Experience::factory()->create(['start_date' => '2019-03-01', 'end_date' => '2020-03-01']);

        Livewire::test(ExperienceManager::class)
            ->assertSeeText('Mar 2019 — Mar 2020 · 1 yr');
    });

    test('shows an empty state when there are no experiences', function () {
        Livewire::test(ExperienceManager::class)
            ->assertSee('No experience yet')
            ->assertSee('Add your first role');
    });
});

describe('saving', function () {
    test('creates a current role without an end date', function () {
        Livewire::test(ExperienceManager::class)
            ->call('create')
            ->set('form.title', 'Staff Engineer')
            ->set('form.company_name', 'Northwind')
            ->set('form.company_website', '')
            ->set('form.start_date', '2024-02-01')
            ->set('form.end_date', '2024-12-01')
            ->set('form.current', true)
            ->set('form.description', '<p>Leading the platform team.</p>')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('show-message', message: 'Experience created.', type: 'success');

        $experience = Experience::sole();

        expect($experience)
            ->title->toBe('Staff Engineer')
            ->company_name->toBe('Northwind')
            ->company_website->toBeNull()
            ->end_date->toBeNull()
            ->and($experience->start_date->toDateString())->toBe('2024-02-01');
    });

    test('requires an end date for a role that has ended', function () {
        Livewire::test(ExperienceManager::class)
            ->set('form.title', 'Staff Engineer')
            ->set('form.company_name', 'Northwind')
            ->set('form.start_date', '2024-02-01')
            ->set('form.description', 'Leading the platform team.')
            ->call('save')
            ->assertHasErrors(['form.end_date' => 'required_unless'])
            ->assertNotDispatched('show-message');

        expect(Experience::count())->toBe(0);
    });

    test('rejects an end date before the start date', function () {
        Livewire::test(ExperienceManager::class)
            ->set('form.title', 'Staff Engineer')
            ->set('form.company_name', 'Northwind')
            ->set('form.start_date', '2024-02-01')
            ->set('form.end_date', '2023-02-01')
            ->set('form.description', 'Leading the platform team.')
            ->call('save')
            ->assertHasErrors(['form.end_date' => 'after']);

        expect(Experience::count())->toBe(0);
    });

    test('loads an experience into the form and updates it', function () {
        $experience = Experience::factory()->current()->create([
            'title' => 'Engineer',
            'start_date' => '2022-05-01',
        ]);

        Livewire::test(ExperienceManager::class)
            ->call('edit', $experience->id)
            ->assertSet('form.title', 'Engineer')
            ->assertSet('form.start_date', '2022-05-01')
            ->assertSet('form.current', true)
            ->set('form.title', 'Senior Engineer')
            ->set('form.current', false)
            ->set('form.end_date', '2024-08-01')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('show-message', message: 'Experience updated.', type: 'success');

        $experience->refresh();

        expect($experience->title)->toBe('Senior Engineer')
            ->and($experience->end_date->toDateString())->toBe('2024-08-01')
            ->and(Experience::count())->toBe(1);
    });
});

describe('deleting', function () {
    test('deletes an experience after confirmation', function () {
        $experience = Experience::factory()->create(['title' => 'Staff Engineer', 'company_name' => 'Northwind']);

        Livewire::test(ExperienceManager::class)
            ->call('confirmDelete', $experience->id)
            ->assertSet('deletingExperienceId', $experience->id)
            ->assertSee('“Staff Engineer at Northwind” will be removed from your career timeline.', false)
            ->call('delete')
            ->assertSet('deletingExperienceId', null)
            ->assertSet('deletingExperienceLabel', '')
            ->assertDispatched('show-message', message: 'Experience deleted.', type: 'success')
            ->assertDontSee('Northwind');

        $this->assertSoftDeleted($experience);
    });

    test('does not delete anything before confirmation', function () {
        $experience = Experience::factory()->create();

        Livewire::test(ExperienceManager::class)
            ->call('confirmDelete', $experience->id);

        $this->assertNotSoftDeleted($experience);
    });
});
