<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BlogStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @property int $reading_time
 * @property-read string $short_details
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

    protected $appends = [
        'short_details',
    ];

    /**
     * Point editor images saved by the old upload endpoint at the public disk.
     *
     * That endpoint stored images on the public disk under "blog/" but linked them as "<host>/blog/<file>",
     * a path nothing serves. A URL whose path is exactly "/blog/<file>" (absolute on any host, or relative)
     * is rewritten to the public disk URL only when that file exists on the disk, so other "/blog/" links
     * are left alone. JSON-escaped slashes (as in Trix's data-trix-attachment) are kept escaped, and any
     * query string or fragment is preserved. Running it on already repaired HTML changes nothing.
     */
    public static function repairLegacyImageUrls(string $details): string
    {
        $pattern = <<<'REGEX'
            ~
            (?: https?:(?:\\?/){2}[^\s"'<>/\\?#&]+   # an absolute URL's scheme and host, slashes maybe JSON-escaped
              | (?<=["'=(;])                         # or a relative URL starting an attribute or JSON value
            )
            \\?/blog\\?/
            (?<file>[^"'<>?#&\\/\r\n\t]++)           # the file name, possibly URL-encoded or with spaces
            (?!\\?/)                                 # and nothing deeper, so "/blog/<dir>/..." is not a match
            ~x
            REGEX;

        $disk = Storage::disk('public');

        return (string) preg_replace_callback($pattern, function (array $matches) use ($disk): string {
            $file = $matches['file'];
            $decodedFile = rawurldecode($file);

            if (preg_match('~[/\\\\]~', $decodedFile) === 1) {
                return $matches[0];
            }

            if (! $disk->fileExists('blog/'.$decodedFile) && ! $disk->fileExists('blog/'.$file)) {
                return $matches[0];
            }

            $url = $disk->url('blog/'.$file);

            return str_contains($matches[0], '\/') ? str_replace('/', '\/', $url) : $url;
        }, $details);
    }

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

    public function markAsArchived()
    {
        $this->update(['status' => BlogStatus::ARCHIVED]);
    }

    protected static function boot()
    {
        parent::boot();

        self::creating(function ($table) {
            $slug = Str::slug($table->title);

            if (Blog::whereSlug($slug)->exists()) {
                $original = $slug;
                $count = 2;

                while (Blog::whereSlug($slug)->exists()) {
                    $slug = "$original-".$count++;
                }
            }

            $table->slug = $slug;
        });

        self::saving(function (Blog $blog): void {
            if ($blog->isDirty('details')) {
                $blog->reading_time = self::estimateReadingTime($blog->details);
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

    // Accessor
    protected function shortDetails(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $value, array $attributes) => Str::limit(strip_tags($attributes['details']), 200)
        );
    }

    /**
     * Estimate how long the given post body takes to read, assuming 200 words per minute.
     */
    private static function estimateReadingTime(?string $details): int
    {
        $wordCount = str_word_count(strip_tags((string) $details));

        return max(1, (int) ceil($wordCount / 200));
    }
}
