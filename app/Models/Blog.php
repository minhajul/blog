<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BlogStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @property int $reading_time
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
                $blog->reading_time = self::estimateReadingTime($blog->details);
                $blog->excerpt = self::excerptFrom($blog->details);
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
        ];
    }

    /**
     * Estimate how long the given post body takes to read, assuming 200 words per minute.
     */
    private static function estimateReadingTime(?string $details): int
    {
        $wordCount = str_word_count(strip_tags((string) $details));

        return max(1, (int) ceil($wordCount / 200));
    }

    /**
     * Build the plain-text excerpt of a post body: tags stripped, entities decoded, whitespace squished, limited to 200 characters.
     *
     * A space is added after line breaks and closing block tags so words from adjacent paragraphs do not run together.
     */
    private static function excerptFrom(?string $details): string
    {
        $spacedHtml = (string) preg_replace('~<(?:br|/(?:p|div|h[1-6]|li|blockquote|pre|figure|figcaption|tr|td|th))\b[^>]*>~i', '$0 ', (string) $details);
        $text = html_entity_decode(strip_tags($spacedHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return Str::limit(Str::squish(str_replace("\u{00A0}", ' ', $text)), 200);
    }
}
