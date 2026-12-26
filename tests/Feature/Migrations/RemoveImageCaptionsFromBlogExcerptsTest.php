<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('rebuilds only the excerpts of posts with captioned editor images', function () {
    DB::table('blogs')->insert([
        [
            'title' => 'Image', 'slug' => 'image', 'status' => 'published', 'excerpt' => 'Screenshot 1.png 45.3 KB Hello',
            'details' => '<div><figure><img src="/1.png"><figcaption class="attachment__caption"><span class="attachment__name">Screenshot 1.png</span> <span class="attachment__size">45.3 KB</span></figcaption></figure>Hello</div>',
        ],
        ['title' => 'Text', 'slug' => 'text', 'status' => 'published', 'excerpt' => 'Stored excerpt', 'details' => '<p>Text only</p>'],
    ]);

    $migration = require database_path('migrations/2026_12_26_181229_remove_image_captions_from_blog_excerpts.php');
    $migration->up();

    expect(DB::table('blogs')->orderBy('id')->pluck('excerpt')->all())->toBe(['Hello', 'Stored excerpt']);
});
