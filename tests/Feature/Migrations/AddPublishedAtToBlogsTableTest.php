<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('dates existing posts by when subscribers were notified, then by creation for published posts', function () {
    $migration = require database_path('migrations/2026_12_26_180305_add_published_at_to_blogs_table.php');
    $migration->down();

    $created = '2026-01-05 10:00:00';
    $notified = '2026-03-20 10:00:00';

    foreach ([
        'published-notified' => ['published', $notified],
        'published-not-notified' => ['published', null],
        'unpublished-again' => ['drafted', $notified],
        'never-published' => ['drafted', null],
        'archived-draft' => ['archived', null],
        'archived-before-newsletter' => ['archived', $created],
    ] as $slug => [$status, $notifiedAt]) {
        DB::table('blogs')->insert([
            'title' => $slug, 'slug' => $slug, 'status' => $status, 'details' => '<p>Body</p>',
            'subscribers_notified_at' => $notifiedAt, 'created_at' => $created, 'updated_at' => $created,
        ]);
    }

    $migration->up();

    expect(DB::table('blogs')->pluck('published_at', 'slug')->all())->toEqual([
        'published-notified' => $notified,
        'published-not-notified' => $created,
        'unpublished-again' => $notified,
        'never-published' => null,
        'archived-draft' => null,
        'archived-before-newsletter' => $created,
    ]);
});
