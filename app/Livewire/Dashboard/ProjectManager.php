<?php

declare(strict_types=1);

namespace App\Livewire\Dashboard;

use App\Livewire\Forms\ProjectForm;
use App\Models\Project;
use Flux\Flux;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.dashboard')]
#[Title('Projects')]
final class ProjectManager extends Component
{
    public ProjectForm $form;

    public ?int $deletingProjectId = null;

    public string $deletingProjectTitle = '';

    public function create(): void
    {
        $this->form->reset();
        $this->resetValidation();

        Flux::modal('project-modal')->show();
    }

    public function edit(Project $project): void
    {
        $this->resetValidation();
        $this->form->setProject($project);

        Flux::modal('project-modal')->show();
    }

    public function save(): void
    {
        $isUpdating = $this->form->project !== null;

        $this->form->save();

        Flux::modal('project-modal')->close();

        $this->dispatch('show-message', message: $isUpdating ? 'Project updated.' : 'Project created.', type: 'success');
    }

    public function confirmDelete(int $projectId): void
    {
        $this->deletingProjectId = $projectId;
        $this->deletingProjectTitle = (string) Project::whereKey($projectId)->value('title');

        Flux::modal('delete-project')->show();
    }

    public function delete(): void
    {
        Project::findOrFail($this->deletingProjectId)->delete();

        $this->reset('deletingProjectId', 'deletingProjectTitle');

        Flux::modal('delete-project')->close();

        $this->dispatch('show-message', message: 'Project deleted.', type: 'success');
    }

    public function render(): View
    {
        return view('livewire.dashboard.project-manager', [
            'projects' => Project::query()->latest()->get(),
        ]);
    }
}
