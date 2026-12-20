<?php

declare(strict_types=1);

namespace App\Livewire\Forms;

use App\Models\Experience;
use Livewire\Attributes\Validate;
use Livewire\Form;

final class ExperienceForm extends Form
{
    public ?Experience $experience = null;

    #[Validate('required|string|max:255')]
    public string $title = '';

    #[Validate('required|string|max:255')]
    public string $company_name = '';

    #[Validate('nullable|url|max:255')]
    public string $company_website = '';

    #[Validate('required|date')]
    public string $start_date = '';

    #[Validate('nullable|required_unless:current,true|date|after:start_date')]
    public ?string $end_date = null;

    #[Validate('required|string')]
    public string $description = '';

    #[Validate('boolean')]
    public bool $current = false;

    public function setExperience(Experience $experience): void
    {
        $this->experience = $experience;

        $this->title = $experience->title;
        $this->company_name = $experience->company_name;
        $this->company_website = (string) $experience->company_website;
        $this->start_date = $experience->start_date->format('Y-m-d');
        $this->end_date = $experience->end_date?->format('Y-m-d');
        $this->description = $experience->description;
        $this->current = $experience->isCurrent();
    }

    public function save(): void
    {
        if ($this->current) {
            $this->end_date = null;
        }

        $validated = $this->validate();

        $attributes = [
            ...collect($validated)->except('current')->all(),
            'company_website' => $validated['company_website'] ?: null,
            'end_date' => $validated['end_date'] ?: null,
        ];

        if ($this->experience) {
            $this->experience->update($attributes);
        } else {
            Experience::create($attributes);
        }

        $this->reset('title', 'company_name', 'company_website', 'start_date', 'end_date', 'description', 'current');
    }
}
