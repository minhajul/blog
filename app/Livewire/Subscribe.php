<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Livewire\Concerns\ProtectsAgainstSpam;
use App\Models\Subscriber;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Component;
use Throwable;

/**
 * The newsletter sign-up form shown in the public footer.
 *
 * Every accepted submission gets the same neutral response, so the form never
 * reveals whether an address is already subscribed.
 */
final class Subscribe extends Component
{
    use ProtectsAgainstSpam;

    public string $email = '';

    public bool $isSubscribed = false;

    public function subscribe(): void
    {
        $this->isSubscribed = false;

        if ($this->isFilledInByBot()) {
            $this->succeed();

            return;
        }

        $this->email = Str::lower(mb_trim($this->email));

        $this->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
        ]);

        if ($this->isRateLimited('subscribe', errorField: 'email', submissions: 'attempts')) {
            return;
        }

        $subscriber = Subscriber::firstOrCreate(['email' => $this->email]);

        if (! $subscriber->isVerified()) {
            try {
                $subscriber->sendConfirmation();
            } catch (Throwable $exception) {
                report($exception);

                $this->addError('email', 'We couldn’t send the confirmation email right now. Please try again later.');

                return;
            }
        }

        $this->succeed();
    }

    public function render(): View
    {
        return view('livewire.subscribe');
    }

    /**
     * Clear the form and show the neutral success message.
     */
    private function succeed(): void
    {
        $this->reset('email', 'leaveEmpty');
        $this->resetValidation();

        $this->isSubscribed = true;
    }
}
