<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\Contact;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('components.layouts.app', ['centered' => true])]
final class ContactUs extends Component
{
    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('required|string|max:255|email:strict')]
    public string $email = '';

    #[Validate('required|string|max:5000')]
    public string $message = '';

    public function submit(): void
    {
        $validatedData = $this->validate();

        Contact::create($validatedData);

        session()->flash('success', 'We have received your message. We shall contact you very soon.');

        $this->redirect(route('contact'));
    }

    public function render(): View
    {
        return view('livewire.contact');
    }
}
