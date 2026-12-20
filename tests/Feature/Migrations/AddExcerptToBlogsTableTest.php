<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('backfills the excerpt of existing posts and drops the column on rollback', function () {
    $migration = require database_path('migrations/2026_12_20_163326_add_excerpt_to_blogs_table.php');

    $migration->down();
    expect(Schema::hasColumn('blogs', 'excerpt'))->toBeFalse();

    DB::table('blogs')->insert([
        ['title' => 'Short', 'slug' => 'short', 'status' => 'published', 'details' => '<p>Fish &amp; chips</p><p>tonight</p>'],
        ['title' => 'Long', 'slug' => 'long', 'status' => 'published', 'details' => '<div>'.str_repeat('b', 250).'</div>'],
    ]);

    $migration->up();

    expect(DB::table('blogs')->orderBy('id')->pluck('excerpt')->all())
        ->toBe(['Fish & chips tonight', str_repeat('b', 200).'...']);
});
