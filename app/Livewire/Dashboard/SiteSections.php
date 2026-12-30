<?php

declare(strict_types=1);

namespace App\Livewire\Dashboard;

use App\Enums\SiteSection;
use App\Models\Setting;
use Illuminate\View\View;
use Livewire\Component;

final class SiteSections extends Component
{
    /**
     * Whether each section is shown on the public site, keyed by section.
     *
     * @var array<string, bool>
     */
    public array $visibility = [];

    public function mount(): void
    {
        $this->visibility = Setting::sectionVisibility();
    }

    public function save(): void
    {
        $sections = array_column(SiteSection::cases(), 'value');

        $validated = $this->validate([
            'visibility' => ['required', 'array:'.implode(',', $sections), 'required_array_keys:'.implode(',', $sections)],
            'visibility.*' => ['boolean'],
        ]);

        foreach (SiteSection::cases() as $section) {
            Setting::setSectionEnabled($section, (bool) $validated['visibility'][$section->value]);
        }

        $this->dispatch('show-message', message: 'Site sections updated.', type: 'success');
    }

    public function render(): View
    {
        return view('livewire.dashboard.site-sections', [
            'sections' => SiteSection::cases(),
        ]);
    }
}
