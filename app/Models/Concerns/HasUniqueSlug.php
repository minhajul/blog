<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Gives a new model a slug made from its title, with a numeric suffix when another record already uses it.
 *
 * @mixin Model
 */
trait HasUniqueSlug
{
    protected static function bootHasUniqueSlug(): void
    {
        static::creating(function (self $model): void {
            $model->slug = $model->uniqueSlug();
        });
    }

    /**
     * The slug before any numeric suffix.
     */
    protected function baseSlug(): string
    {
        return Str::slug($this->title);
    }

    private function uniqueSlug(): string
    {
        $original = $this->baseSlug();
        $slug = $this->fitSlug($original);
        $count = 2;

        while (static::query()->where('slug', $slug)->exists()) {
            $slug = $this->fitSlug($original, '-'.$count++);
        }

        return $slug;
    }

    /**
     * Shorten the slug so that it still fits its 255-character column with the suffix added.
     *
     * A slug can be longer than its title, because some letters become two or more (such as "ß" to "ss").
     */
    private function fitSlug(string $slug, string $suffix = ''): string
    {
        $maxLength = 255 - mb_strlen($suffix);

        return (mb_strlen($slug) > $maxLength ? mb_rtrim(mb_substr($slug, 0, $maxLength), '-') : $slug).$suffix;
    }
}
