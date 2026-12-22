<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('marks posts that were already out as sent, but not drafts', function () {
    $migration = require database_path('migrations/2026_12_22_141251_add_subscribers_notified_at_to_blogs_table.php');
    $migration->down();

    foreach (['published', 'archived', 'drafted'] as $index => $status) {
        DB::table('blogs')->insert([
            'title' => $status, 'slug' => $status, 'status' => $status, 'details' => '<p>Body</p>',
            'created_at' => now()->subDays($index + 1), 'updated_at' => now(),
        ]);
    }

    $migration->up();

    expect(DB::table('blogs')->pluck('subscribers_notified_at', 'status')->map(fn (?string $value): bool => $value !== null)->all())
        ->toBe(['published' => true, 'archived' => true, 'drafted' => false]);

    $migration->down();
    expect(Schema::hasColumn('blogs', 'subscribers_notified_at'))->toBeFalse();
    $migration->up();
});
