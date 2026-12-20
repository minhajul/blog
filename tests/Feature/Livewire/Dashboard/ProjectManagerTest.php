<?php

declare(strict_types=1);

use App\Livewire\Dashboard\ProjectManager;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

describe('listing', function () {
    test('shows each project with its link host and technologies', function () {
        Project::factory()->create([
            'title' => 'Weather station',
            'url' => 'https://www.weather.test/app',
            'technologies' => ['Laravel', 'Livewire'],
        ]);

        Livewire::test(ProjectManager::class)
            ->assertOk()
            ->assertSee('Weather station')
            ->assertSeeHtml('<span class="truncate">weather.test</span>')
            ->assertSeeInOrder(['Laravel', 'Livewire']);
    });

    test('shows an empty state when there are no projects', function () {
        Livewire::test(ProjectManager::class)
            ->assertSee('No projects yet')
            ->assertSee('Add your first project');
    });
});

describe('saving', function () {
    test('creates a project from the form', function () {
        Livewire::test(ProjectManager::class)
            ->call('create')
            ->set('form.title', 'Weather station')
            ->set('form.url', 'https://weather.test')
            ->set('form.technologies', ' Laravel, , Livewire ,Tailwind CSS ')
            ->set('form.description', 'Logs local weather readings.')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('form.title', '')
            ->assertDispatched('show-message', message: 'Project created.', type: 'success');

        $project = Project::sole();

        expect($project)
            ->title->toBe('Weather station')
            ->url->toBe('https://weather.test')
            ->technologies->toBe(['Laravel', 'Livewire', 'Tailwind CSS'])
            ->description->toBe('Logs local weather readings.');
    });

    test('does not create a project with an invalid link', function () {
        Livewire::test(ProjectManager::class)
            ->set('form.title', 'Weather station')
            ->set('form.url', 'not a link')
            ->set('form.technologies', 'Laravel')
            ->set('form.description', 'Logs local weather readings.')
            ->call('save')
            ->assertHasErrors(['form.url' => 'url'])
            ->assertNotDispatched('show-message');

        expect(Project::count())->toBe(0);
    });

    test('loads a project into the form and updates it', function () {
        $project = Project::factory()->create([
            'title' => 'Old title',
            'technologies' => ['PHP', 'Redis'],
        ]);

        Livewire::test(ProjectManager::class)
            ->call('edit', $project->id)
            ->assertSet('form.title', 'Old title')
            ->assertSet('form.technologies', 'PHP, Redis')
            ->set('form.title', 'New title')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('show-message', message: 'Project updated.', type: 'success');

        expect($project->fresh()->title)->toBe('New title')
            ->and(Project::count())->toBe(1);
    });
});

describe('deleting', function () {
    test('deletes a project after confirmation', function () {
        $project = Project::factory()->create(['title' => 'Weather station']);

        Livewire::test(ProjectManager::class)
            ->call('confirmDelete', $project->id)
            ->assertSet('deletingProjectId', $project->id)
            ->assertSee('“Weather station” will be removed from your site.', false)
            ->call('delete')
            ->assertSet('deletingProjectId', null)
            ->assertSet('deletingProjectTitle', '')
            ->assertDispatched('show-message', message: 'Project deleted.', type: 'success')
            ->assertDontSee('Weather station');

        $this->assertSoftDeleted($project);
    });

    test('does not delete anything before confirmation', function () {
        $project = Project::factory()->create();

        Livewire::test(ProjectManager::class)
            ->call('confirmDelete', $project->id);

        $this->assertNotSoftDeleted($project);
    });
});
