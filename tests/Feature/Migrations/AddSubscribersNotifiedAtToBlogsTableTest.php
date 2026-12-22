<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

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

    expect(DB::table('blogs')->whereNotNull('subscribers_notified_at')->orderBy('status')->pluck('status')->all())
        ->toBe(['archived', 'published']);
});
