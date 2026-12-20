<?php

declare(strict_types=1);

use App\Models\Experience;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

describe('Experience Model', function () {
    it('casts start_date and end_date as date objects', function () {
        $experience = Experience::factory()->create([
            'start_date' => '2022-01-01',
            'end_date' => '2023-01-01',
        ]);

        expect($experience->start_date)->toBeInstanceOf(Carbon::class)
            ->and($experience->end_date)->toBeInstanceOf(Carbon::class);
    });

    it('determines current experience correctly', function () {
        $current = Experience::factory()->make([
            'end_date' => null,
        ]);

        $past = Experience::factory()->make([
            'end_date' => now()->subYear(),
        ]);

        expect($current->isCurrent())->toBeTrue()
            ->and($past->isCurrent())->toBeFalse();
    });

    it('formats the period of a current experience as running to the present', function () {
        $experience = Experience::factory()->current()->make([
            'start_date' => Carbon::parse('2021-02-01'),
        ]);

        expect($experience->workDuration)->toBe('Feb 2021 — Present');
    });

    it('formats the period of a completed experience', function () {
        $experience = Experience::factory()->make([
            'start_date' => Carbon::parse('2019-03-01'),
            'end_date' => Carbon::parse('2022-08-01'),
        ]);

        expect($experience->workDuration)->toBe('Mar 2019 — Aug 2022');
    });

    it('orders the timeline with current roles first, then the newest start', function () {
        $oldest = Experience::factory()->create(['start_date' => '2015-01-01', 'end_date' => '2017-01-01']);
        $current = Experience::factory()->current()->create(['start_date' => '2017-06-01']);
        $newestPast = Experience::factory()->create(['start_date' => '2021-02-01', 'end_date' => '2022-01-01']);
        $sameStartLater = Experience::factory()->create(['start_date' => '2021-02-01', 'end_date' => '2021-12-01']);

        expect(Experience::query()->timeline()->pluck('id')->all())
            ->toBe([$current->id, $sameStartLater->id, $newestPast->id, $oldest->id]);
    });

    it('counts a role shorter than a month as one month', function () {
        $experience = Experience::factory()->make([
            'start_date' => Carbon::parse('2024-03-01'),
            'end_date' => Carbon::parse('2024-03-20'),
        ]);

        expect($experience->tenure())->toBe('1 mo');
    });

    it('spells out years and months of tenure', function () {
        $experience = Experience::factory()->make([
            'start_date' => Carbon::parse('2018-01-01'),
            'end_date' => Carbon::parse('2021-02-01'),
        ]);

        expect($experience->tenure())->toBe('3 yrs 1 mo');
    });
});
