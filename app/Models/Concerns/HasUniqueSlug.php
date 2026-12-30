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
        $slug = $original;
        $count = 2;

        while (static::query()->where('slug', $slug)->exists()) {
            $slug = "$original-".$count++;
        }

        return $slug;
    }
}
