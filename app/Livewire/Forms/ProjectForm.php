<?php

declare(strict_types=1);

namespace App\Livewire\Forms;

use App\Models\Project;
use Livewire\Attributes\Validate;
use Livewire\Form;

final class ProjectForm extends Form
{
    public ?Project $project = null;

    #[Validate('required|string|max:255')]
    public string $title = '';

    #[Validate('required|url|max:255')]
    public string $url = '';

    /**
     * Comma-separated list, stored as an array on the project.
     */
    #[Validate('required|string')]
    public string $technologies = '';

    #[Validate('required|string')]
    public string $description = '';

    public function setProject(Project $project): void
    {
        $this->project = $project;

        $this->title = $project->title;
        $this->url = (string) $project->url;
        $this->description = $project->description;
        $this->technologies = implode(', ', $project->technologies ?? []);
    }

    public function save(): void
    {
        $validated = $this->validate();

        $validated['technologies'] = array_values(array_filter(
            array_map(trim(...), explode(',', $this->technologies)),
            fn (string $technology): bool => $technology !== '',
        ));

        if ($this->project) {
            $this->project->update($validated);
        } else {
            Project::create($validated);
        }

        $this->reset('title', 'url', 'technologies', 'description');
    }
}
