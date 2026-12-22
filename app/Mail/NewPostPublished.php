<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

/**
 * Tells one subscriber about a newly published post, with their own unsubscribe link.
 *
 * It carries plain values rather than models, so each queued email renders without database queries.
 */
final class NewPostPublished extends Mailable
{
    use Queueable;

    public function __construct(
        public string $title,
        public string $excerpt,
        public int $readingTime,
        public string $postUrl,
        public ?string $bannerUrl,
        public string $unsubscribeUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'New post: '.$this->title,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.posts.published',
        );
    }

    /**
     * List-Unsubscribe headers let mail clients offer their own one-click unsubscribe button.
     */
    public function headers(): Headers
    {
        return new Headers(
            text: [
                'List-Unsubscribe' => '<'.$this->unsubscribeUrl.'>',
                'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
            ],
        );
    }
}
