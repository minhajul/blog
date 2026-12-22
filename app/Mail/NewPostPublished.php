<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Blog;
use App\Models\Subscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

/**
 * Tells one subscriber about a newly published post, with their own unsubscribe link.
 */
final class NewPostPublished extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Blog $blog,
        public Subscriber $subscriber,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'New post: '.$this->blog->title,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.posts.published',
            with: [
                'postUrl' => route('blog.show', $this->blog),
                'bannerUrl' => $this->blog->banner_path ? $this->blog->bannerUrl() : null,
                'unsubscribeUrl' => $this->subscriber->unsubscribeUrl(),
            ],
        );
    }

    /**
     * List-Unsubscribe headers let mail clients offer their own one-click unsubscribe button.
     */
    public function headers(): Headers
    {
        return new Headers(
            text: [
                'List-Unsubscribe' => '<'.$this->subscriber->unsubscribeUrl().'>',
                'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
            ],
        );
    }
}
