<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUniqueSlug;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

final class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory, HasUniqueSlug, SoftDeletes;

    protected $fillable = [
        'title',
        'slug',
        'url',
        'technologies',
        'description',
    ];

    protected $casts = [
        'technologies' => 'array',
    ];

    protected $appends = [
        'short_description',
    ];

    /**
     * The project link's host without a leading "www.", or an empty string when there is no link.
     */
    public function host(): string
    {
        return Str::chopStart((string) parse_url((string) $this->url, PHP_URL_HOST), 'www.');
    }

    // Accessor
    protected function shortDescription(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $value, array $attributes) => Str::limit(strip_tags($attributes['description']), 200)
        );
    }
}
