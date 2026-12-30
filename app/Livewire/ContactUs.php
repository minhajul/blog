<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\Contact;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Throwable;

#[Layout('components.layouts.app', ['centered' => true])]
final class ContactUs extends Component
{
    /**
     * Accepted messages allowed per IP address within the decay window.
     */
    public const int MAX_ATTEMPTS_PER_IP = 5;

    /**
     * How long, in seconds, the per-IP attempt count is kept.
     */
    public const int ATTEMPT_DECAY_SECONDS = 3600;

    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('required|string|max:255|email:strict')]
    public string $email = '';

    #[Validate('required|string|max:5000')]
    public string $message = '';

    /**
     * Honeypot: hidden from people, so only bots fill it in.
     */
    public string $website = '';

    public function submit(): void
    {
        if ($this->website !== '') {
            $this->succeed();

            return;
        }

        $validatedData = $this->validate();

        $rateLimitKey = 'contact:'.request()->ip();

        if (! RateLimiter::attempt($rateLimitKey, self::MAX_ATTEMPTS_PER_IP, fn (): bool => true, self::ATTEMPT_DECAY_SECONDS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($rateLimitKey) / 60);

            $this->addError('message', 'Too many messages. Please try again in '.Str::plural('minute', $minutes, prependCount: true).'.');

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
