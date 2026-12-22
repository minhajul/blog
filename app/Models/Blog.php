<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BlogStatus;
use App\Mail\NewPostPublished;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @property int $reading_time
 * @property \Illuminate\Support\Carbon|null $subscribers_notified_at
 * @property string $excerpt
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
        $banner = $this->banner_path;

        if (! empty($banner)) {
            return Storage::disk('public')->url($banner);
        }

        return 'https://picsum.photos/seed/picsum/450/250';
    }

    /**
     * Queue an email about this post to every verified subscriber, the first time it is published.
     *
     * The post is marked as sent before the emails are queued, so a second save can never send them twice.
     *
     * @return int How many subscribers were emailed (0 when unpublished or already sent).
     */
    public function notifySubscribers(): int
    {
        if (! $this->isPublished() || $this->subscribers_notified_at !== null) {
            return 0;
        }

        $this->forceFill(['subscribers_notified_at' => now()])->save();

        $emailed = 0;

        Subscriber::verified()->chunkById(100, function (Collection $subscribers) use (&$emailed): void {
            foreach ($subscribers as $subscriber) {
                Mail::to($subscriber->email)->queue(new NewPostPublished($this, $subscriber));
                $emailed++;
            }
        });

        return $emailed;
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
            $slug = Str::slug($blog->title);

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
        ];
    }

    /**
     * The post body as plain text, used for its reading time (200 words per minute) and excerpt.
     *
     * Tags are stripped, entities decoded and whitespace squished (non-breaking spaces included). A space is added
     * after line breaks and closing block tags so words from adjacent paragraphs do not run together.
     */
    private static function plainText(?string $details): string
    {
        $spacedHtml = (string) preg_replace('~<(?:br|/(?:p|div|h[1-6]|li|blockquote|pre|figure|figcaption|tr|td|th))\b[^>]*>~i', '$0 ', (string) $details);

        return Str::squish(html_entity_decode(strip_tags($spacedHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
}
