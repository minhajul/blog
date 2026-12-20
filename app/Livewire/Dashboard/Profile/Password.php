<?php

declare(strict_types=1);

namespace App\Livewire\Dashboard\Profile;

use Illuminate\View\View;
use Livewire\Component;

final class Password extends Component
{
    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function update(): void
    {
        $this->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'min:6'],
        ]);

        auth()->user()->update([
            'password' => $this->password,
        ]);

        $this->reset();

        $this->dispatch('show-message', message: 'Password updated.', type: 'success');
    }

    public function render(): View
    {
        return view('livewire.dashboard.profile.password');
    }
}
