<?php

declare(strict_types=1);

namespace App\Livewire\Dashboard;

use App\Livewire\Forms\ExperienceForm;
use App\Models\Experience;
use Flux\Flux;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.dashboard')]
#[Title('Experiences')]
final class ExperienceManager extends Component
{
    public ExperienceForm $form;

    public ?int $deletingExperienceId = null;

    public string $deletingExperienceLabel = '';

    public function create(): void
    {
        $this->form->reset();
        $this->resetValidation();

        Flux::modal('experience-modal')->show();
    }

    public function edit(Experience $experience): void
    {
        $this->resetValidation();
        $this->form->setExperience($experience);

        Flux::modal('experience-modal')->show();
    }

    public function save(): void
    {
        $isUpdating = $this->form->experience !== null;

        $this->form->save();

        Flux::modal('experience-modal')->close();

        $this->dispatch('show-message', message: $isUpdating ? 'Experience updated.' : 'Experience created.', type: 'success');
    }

    public function confirmDelete(int $experienceId): void
    {
        $experience = Experience::query()->select(['id', 'title', 'company_name'])->findOrFail($experienceId);

        $this->deletingExperienceId = $experience->id;
        $this->deletingExperienceLabel = "{$experience->title} at {$experience->company_name}";

        Flux::modal('delete-experience')->show();
    }

    public function delete(): void
    {
        Experience::findOrFail($this->deletingExperienceId)->delete();

        $this->reset('deletingExperienceId', 'deletingExperienceLabel');

        Flux::modal('delete-experience')->close();

        $this->dispatch('show-message', message: 'Experience deleted.', type: 'success');
    }

    public function render(): View
    {
        return view('livewire.dashboard.experience-manager', [
            'experiences' => Experience::query()
                ->orderByRaw('end_date IS NOT NULL')
                ->orderByDesc('start_date')
                ->get(),
        ]);
    }
}
