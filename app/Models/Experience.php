<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ExperienceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

final class Experience extends Model
{
    /** @use HasFactory<ExperienceFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'company_name',
        'company_website',
        'start_date',
        'end_date',
        'description',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    /**
     * Order roles as a career timeline: current roles first, then the most recently started.
     *
     * @param  Builder<self>  $builder
     * @return Builder<self>
     */
    public function scopeTimeline(Builder $builder): Builder
    {
        return $builder
            ->orderByRaw('end_date IS NOT NULL')
            ->orderByDesc('start_date')
            ->orderByDesc('id');
    }

    public function isCurrent(): bool
    {
        return is_null($this->end_date);
    }

    /**
     * How long the role lasted, e.g. "2 yrs 3 mos", counted up to today while it is current.
     */
    public function tenure(): string
    {
        $months = max(1, (int) $this->start_date->diffInMonths($this->end_date ?? now()));
        $years = intdiv($months, 12);
        $remainingMonths = $months % 12;

        return collect([
            $years > 0 ? $years.' '.($years === 1 ? 'yr' : 'yrs') : null,
            $remainingMonths > 0 ? $remainingMonths.' '.($remainingMonths === 1 ? 'mo' : 'mos') : null,
        ])->filter()->implode(' ');
    }

    /**
     * The period the role spans, e.g. "Jan 2023 — Present" or "Mar 2019 — Aug 2022".
     *
     * @return Attribute<non-falsy-string, never>
     */
    protected function workDuration(): Attribute
    {
        return Attribute::get(
            fn (): string => $this->start_date->format('M Y').' — '.($this->end_date?->format('M Y') ?? 'Present')
        );
    }
}
