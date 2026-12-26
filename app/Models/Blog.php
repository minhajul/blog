<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BlogStatus;
use App\Mail\NewPostPublished;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @property int $reading_time
 * @property Carbon|null $subscribers_notified_at
 * @property Carbon|null $published_at When the post was first published; kept if it is unpublished and published again.
 * @property string $excerpt
 * @property Carbon $created_at
 */
final class Blog extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'status',
        'details',
        'banner_path',
        'hit_count',
    ];

    // Scopes
    public function scopePublished(Builder $builder): Builder
    {
        return $builder->where('status', BlogStatus::PUBLISHED);
    }

    public function scopeDrafted(Builder $builder): Builder
    {
        return $builder->where('status', BlogStatus::DRAFTED);
    }

    public function scopeArchived(Builder $builder): Builder
    {
        return $builder->where('status', BlogStatus::ARCHIVED);
    }

    // Methods
    /**
     * Get the public URL of the banner, or a placeholder image when the post has none.
     */
    public function bannerUrl(): string
    {
        return $this->uploadedBannerUrl() ?? 'https://picsum.photos/seed/picsum/450/250';
    }

    /**
     * Get the public URL of the uploaded banner, or null when the post has none.
     */
    public function uploadedBannerUrl(): ?string
    {
        return $this->banner_path ? Storage::disk('public')->url($this->banner_path) : null;
    }

    /**
     * The date shown on the post: when it was first published, or created if it has no publish date (such as a draft preview).
     */
    public function displayDate(): Carbon
    {
        return $this->published_at ?? $this->created_at;
    }

    /**
     * Email every verified subscriber about this post, the first time it is published.
     *
     * The post is claimed with a single conditional update before anything is sent, so two overlapping
     * publishes (a double click, two open tabs) can never both send it. Subscribers are then queued in
     * batches of 100, each its own small job, so a failed or retried batch only affects those 100 people
     * and the publish request stays fast however many subscribers there are.
     *
     * @return int How many subscribers will be emailed (0 when unpublished or already sent).
     */
    public function notifySubscribers(): int
    {
        if (! $this->isPublished() || ! $this->claimSubscriberNotification()) {
            return 0;
        }

        $blogId = $this->id;
        $emailed = 0;

        Subscriber::verified()->select('id')->chunkById(100, function (Collection $batch) use ($blogId, &$emailed): void {
            $subscriberIds = $batch->modelKeys();

            dispatch(static fn () => Blog::find($blogId)?->queueNewPostEmailsTo($subscriberIds));

            $emailed += count($subscriberIds);
        });

        return $emailed;
    }

    /**
     * Queue this post's email to one batch of subscribers. Runs on the queue, so the links are built from
     * APP_URL, and each email carries plain values rather than models it would have to reload.
     *
     * @param  list<int>  $subscriberIds
     */
    public function queueNewPostEmailsTo(array $subscriberIds): void
    {
        if (! $this->isPublished()) {
            return;
        }

        $post = [
            'title' => $this->title,
            'excerpt' => $this->excerpt,
            'readingTime' => $this->reading_time,
            'postUrl' => route('blog.show', $this),
            'bannerUrl' => $this->uploadedBannerUrl(),
        ];

        Subscriber::verified()->whereKey($subscriberIds)->select(['id', 'email'])->each(function (Subscriber $subscriber) use ($post): void {
            Mail::to($subscriber->email)->queue(new NewPostPublished(...$post, unsubscribeUrl: $subscriber->unsubscribeUrl()));
        });
    }

    public function isPublished(): bool
    {
        return $this->status === BlogStatus::PUBLISHED;
    }

    public function isDrafted(): bool
    {
        return $this->status === BlogStatus::DRAFTED;
    }

    public function isArchived(): bool
    {
        return $this->status === BlogStatus::ARCHIVED;
    }

    public function markAsArchived(): void
    {
        $this->update(['status' => BlogStatus::ARCHIVED]);
    }

    protected static function boot(): void
    {
        parent::boot();

        self::creating(function (Blog $blog): void {
            // Titles made only of emoji or symbols slug to an empty string, which has no URL.
            $slug = Str::slug($blog->title) ?: 'post';

            if (Blog::whereSlug($slug)->exists()) {
                $original = $slug;
                $count = 2;

                while (Blog::whereSlug($slug)->exists()) {
                    $slug = "$original-".$count++;
                }
            }

            $blog->slug = $slug;
        });

        self::saving(function (Blog $blog): void {
            if ($blog->isPublished()) {
                $blog->published_at ??= now();
            }

            if ($blog->isDirty('details')) {
                $text = self::plainText($blog->details);

                $blog->reading_time = max(1, (int) ceil(str_word_count($text) / 200));
                $blog->excerpt = Str::limit($text, 200);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => BlogStatus::class,
            'reading_time' => 'integer',
            'subscribers_notified_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    /**
     * The post body as plain text, used for its reading time (200 words per minute) and excerpt.
     *
     * Tags are stripped, entities decoded and whitespace squished (non-breaking spaces included). A space is added
     * after line breaks and closing block tags so words from adjacent paragraphs do not run together. Captions of
     * editor images are left out: they default to the file name and size, and the post page hides them.
     */
    private static function plainText(?string $details): string
    {
        $withoutCaptions = (string) preg_replace('~<figcaption\b[^>]*\battachment__caption\b.*?</figcaption>~is', ' ', (string) $details);
        $spacedHtml = (string) preg_replace('~<(?:br|/(?:p|div|h[1-6]|li|blockquote|pre|figure|figcaption|tr|td|th))\b[^>]*>~i', '$0 ', $withoutCaptions);

        return Str::squish(html_entity_decode(strip_tags($spacedHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /**
     * Mark the post as sent to subscribers, unless another request already has.
     */
    private function claimSubscriberNotification(): bool
    {
        $notifiedAt = now();

        $claimed = self::query()
            ->whereKey($this->getKey())
            ->whereNull('subscribers_notified_at')
            ->update(['subscribers_notified_at' => $notifiedAt]) === 1;

        if ($claimed) {
            $this->forceFill(['subscribers_notified_at' => $notifiedAt])->syncOriginalAttribute('subscribers_notified_at');
        }

        return $claimed;
    }
}
