<?php

declare(strict_types=1);

namespace App\Livewire\Dashboard;

use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.dashboard')]
#[Title('Settings')]
final class Settings extends Component
{
    public function render(): View
    {
        return view('livewire.dashboard.settings');
    }
}
