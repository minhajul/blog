<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Subscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

final class SubscriberConfirmation extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * How many days the confirmation link stays valid.
     */
    public const int LINK_LIFETIME_DAYS = 7;

    public $subscriber;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(Subscriber $subscriber)
    {
        $this->subscriber = $subscriber;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build(): self
    {
        return $this->subject('Confirm your subscription to '.config('app.name'))->markdown('emails.subscriber.confirmation', [
            'url' => URL::temporarySignedRoute('subscription.verify', now()->addDays(self::LINK_LIFETIME_DAYS), ['email' => $this->subscriber->email]),
            'expiresInDays' => self::LINK_LIFETIME_DAYS,
        ]);
    }
}
