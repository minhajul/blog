<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\Subscriber;
use Illuminate\Support\Facades\RateLimiter;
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
    /**
     * Accepted submissions allowed per IP address within the decay window.
     */
    public const int MAX_ATTEMPTS_PER_IP = 5;

    /**
     * How long, in seconds, the per-IP attempt count is kept.
     */
    public const int ATTEMPT_DECAY_SECONDS = 3600;

    public string $email = '';

    /**
     * Honeypot: hidden from people, so only bots fill it in.
     */
    public string $website = '';

    public bool $isSubscribed = false;

    public function subscribe(): void
    {
        $this->isSubscribed = false;

        if ($this->website !== '') {
            $this->succeed();

            return;
        }

        $this->email = Str::lower(mb_trim($this->email));

        $this->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
        ]);

        $rateLimitKey = 'subscribe:'.request()->ip();

        if (! RateLimiter::attempt($rateLimitKey, self::MAX_ATTEMPTS_PER_IP, fn (): bool => true, self::ATTEMPT_DECAY_SECONDS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($rateLimitKey) / 60);

            $this->addError('email', 'Too many attempts. Please try again in '.Str::plural('minute', $minutes, prependCount: true).'.');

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
        $this->reset('email', 'website');
        $this->resetValidation();

        $this->isSubscribed = true;
    }
}
