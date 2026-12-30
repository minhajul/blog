<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Str;

/**
 * Tells the site owner about a new contact message. Replying to it writes to the sender.
 *
 * It carries plain values rather than the model, so it still arrives if the message is deleted first. The dashboard
 * link is made when the queue renders the email, from APP_URL, because the sender controls their own request's host.
 */
final class ContactMessageReceived extends Mailable
{
    use Queueable;

    public function __construct(
        public string $senderName,
        public string $senderEmail,
        public string $body,
        public int $contactId,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->senderEmail, $this->senderName)],
            subject: 'New message from '.Str::squish($this->senderName),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.contact.received',
            with: ['dashboardUrl' => route('contacts.index', ['selected' => $this->contactId])],
        );
    }
}
