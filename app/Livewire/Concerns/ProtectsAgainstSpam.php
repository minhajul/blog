<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Component;

/**
 * Spam protection for public forms: a honeypot field (rendered by `<x-honeypot />`) and a limit per IP address.
 *
 * @mixin Component
 */
trait ProtectsAgainstSpam
{
    /**
     * Accepted submissions allowed per IP address within the decay window.
     */
    public const int MAX_ATTEMPTS_PER_IP = 5;

    /**
     * How long, in seconds, the per-IP attempt count is kept.
     */
    public const int ATTEMPT_DECAY_SECONDS = 3600;

    /**
     * Honeypot: hidden from people, so only bots fill it in. Its name must not be one that browsers or password
     * managers fill in by themselves (such as "website"), or real submissions would be dropped.
     */
    public string $leaveEmpty = '';

    private function isFilledInByBot(): bool
    {
        return $this->leaveEmpty !== '';
    }

    /**
     * Count this submission against the sender's limit, or show an error on the field when the limit is reached.
     */
    private function isRateLimited(string $form, string $errorField, string $submissions): bool
    {
        $rateLimitKey = $form.':'.request()->ip();

        if (RateLimiter::attempt($rateLimitKey, self::MAX_ATTEMPTS_PER_IP, fn (): bool => true, self::ATTEMPT_DECAY_SECONDS)) {
            return false;
        }

        $minutes = (int) ceil(RateLimiter::availableIn($rateLimitKey) / 60);

        $this->addError($errorField, "Too many {$submissions}. Please try again in ".Str::plural('minute', $minutes, prependCount: true).'.');

        return true;
    }
}
