<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Livewire\Concerns\ProtectsAgainstSpam;
use App\Models\Contact;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Throwable;

#[Layout('components.layouts.app', ['centered' => true])]
final class ContactUs extends Component
{
    use ProtectsAgainstSpam;

    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('required|string|max:255|email:strict')]
    public string $email = '';

    #[Validate('required|string|max:5000')]
    public string $message = '';

    public function submit(): void
    {
        if ($this->isFilledInByBot()) {
            $this->succeed();

            return;
        }

        $validatedData = $this->validate();

        if ($this->isRateLimited('contact', errorField: 'message', submissions: 'messages')) {
            return;
        }

        $contact = Contact::create($validatedData);

        try {
            $contact->notifyOwner();
        } catch (Throwable $exception) {
            // The message is already saved and shown in the dashboard, so the sender still succeeded.
            report($exception);
        }

        $this->succeed();
    }

    public function render(): View
    {
        return view('livewire.contact');
    }

    /**
     * Show the success message on a fresh contact page.
     */
    private function succeed(): void
    {
        session()->flash('success', 'We have received your message. We shall contact you very soon.');

        $this->redirect(route('contact'));
    }
}
