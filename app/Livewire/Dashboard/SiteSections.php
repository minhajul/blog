<?php

declare(strict_types=1);

namespace App\Livewire\Dashboard;

use App\Enums\SiteSection;
use App\Models\Setting;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class SiteSections extends Component
{
    /**
     * Whether each section is shown on the public site, keyed by section.
     *
     * @var array<string, bool>
     */
    public array $visibility = [];

    /**
     * The visibility the form was loaded with, used to save only the switches that changed.
     *
     * @var array<string, bool>
     */
    #[Locked]
    public array $loadedVisibility = [];

    public function mount(): void
    {
        $this->loadVisibility();
    }

    public function save(): void
    {
        $sections = implode(',', SiteSection::values());

        $validated = $this->validate([
            'visibility' => ['array:'.$sections, 'required_array_keys:'.$sections],
            'visibility.*' => ['boolean'],
        ]);

        foreach (SiteSection::cases() as $section) {
            $isEnabled = (bool) $validated['visibility'][$section->value];

            if ($isEnabled !== $this->loadedVisibility[$section->value]) {
                Setting::setSectionEnabled($section, $isEnabled);
            }
        }

        $this->loadVisibility();

        $this->dispatch('site-sections-updated', visibility: $this->visibility, savedAt: microtime(true));
        $this->dispatch('show-message', message: 'Site sections updated.', type: 'success');
    }

    public function render(): View
    {
        return view('livewire.dashboard.site-sections', [
            'sections' => SiteSection::cases(),
        ]);
    }

    private function loadVisibility(): void
    {
        $this->visibility = $this->loadedVisibility = Setting::sectionVisibility();
    }
}
