<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->migration = require database_path('migrations/2026_12_20_160857_repair_legacy_editor_image_urls_in_blogs_table.php');

    Storage::fake('public', ['url' => 'https://example.dev/storage']);
    Storage::disk('public')->put('blog/diagram_1700000000.png', 'image');
    Storage::disk('public')->put('blog/my photo_1700000001.jpg', 'image');
});

/**
 * Build the HTML Trix stores for an attached image, with the attachment JSON escaped into the attribute.
 */
function trixFigure(string $url, bool $escapeSlashes = false): string
{
    $attachment = json_encode(
        ['contentType' => 'image/png', 'filename' => 'diagram.png', 'href' => $url.'?content-disposition=attachment', 'url' => $url],
        $escapeSlashes ? 0 : JSON_UNESCAPED_SLASHES,
    );

    return '<figure data-trix-attachment="'.htmlspecialchars($attachment, ENT_QUOTES).'" data-trix-content-type="image/png">'
        .'<a href="'.$url.'?content-disposition=attachment"><img src="'.$url.'" width="640"></a></figure>';
}

it('rewrites every place Trix stores a legacy image url', function (string $legacyUrl, bool $escapeSlashes) {
    $repaired = $this->migration->repairLegacyImageUrls('<div>Intro</div>'.trixFigure($legacyUrl, $escapeSlashes));

    expect($repaired)->toBe('<div>Intro</div>'.trixFigure('https://example.dev/storage/blog/diagram_1700000000.png', $escapeSlashes));
})->with([
    'local host' => ['http://blog.test/blog/diagram_1700000000.png', false],
    'local host with escaped slashes' => ['http://blog.test/blog/diagram_1700000000.png', true],
    'localhost with a port' => ['http://localhost:8000/blog/diagram_1700000000.png', false],
    'production host with escaped slashes' => ['https://minhajul.dev/blog/diagram_1700000000.png', true],
    'relative' => ['/blog/diagram_1700000000.png', false],
    'relative with escaped slashes' => ['/blog/diagram_1700000000.png', true],
]);

it('rewrites file names with spaces whether or not they are url-encoded', function (string $fileName) {
    expect($this->migration->repairLegacyImageUrls('<img src="http://blog.test/blog/'.$fileName.'">'))
        ->toBe('<img src="https://example.dev/storage/blog/'.$fileName.'">');
})->with(['my photo_1700000001.jpg', 'my%20photo_1700000001.jpg']);

it('leaves urls alone unless they point at an existing file under /blog/', function (string $html) {
    expect($this->migration->repairLegacyImageUrls($html))->toBe($html);
})->with([
    'external post link' => ['<a href="https://example.com/blog/my-post">Read more</a>'],
    'missing file' => ['<img src="http://blog.test/blog/gone_1700000000.png">'],
    'existing file under another path' => ['<img src="https://example.com/assets/blog/diagram_1700000000.png">'],
    'encoded path traversal' => ['<img src="http://blog.test/blog/..%2F..%2F.env">'],
    'nested path' => ['<img src="http://blog.test/blog/diagram_1700000000.png/thumb.png">'],
    'already a storage url' => [trixFigure('http://blog.test/storage/blog/diagram_1700000000.png')],
    'path in prose' => ['<p>Files live in storage/blog/diagram_1700000000.png</p>'],
]);

it('is idempotent', function () {
    $html = trixFigure('http://blog.test/blog/diagram_1700000000.png', escapeSlashes: true)
        .'<a href="https://example.com/blog/my-post">Read more</a>';

    $repairedOnce = $this->migration->repairLegacyImageUrls($html);

    expect($repairedOnce)->not->toBe($html)
        ->and($this->migration->repairLegacyImageUrls($repairedOnce))->toBe($repairedOnce);
});

it('repairs stored post bodies when the migration runs', function () {
    $legacyDetails = trixFigure('http://blog.test/blog/diagram_1700000000.png');
    $untouchedDetails = '<a href="https://example.com/blog/my-post">Read more</a>';

    $now = now()->subDay()->startOfSecond();
    $row = ['title' => 'Post', 'status' => 'published', 'reading_time' => 7, 'created_at' => $now, 'updated_at' => $now];
    $legacyId = DB::table('blogs')->insertGetId([...$row, 'slug' => 'legacy', 'details' => $legacyDetails]);
    $untouchedId = DB::table('blogs')->insertGetId([...$row, 'slug' => 'untouched', 'details' => $untouchedDetails]);

    $this->migration->up();

    $legacy = DB::table('blogs')->find($legacyId);

    expect($legacy->details)->toBe(trixFigure('https://example.dev/storage/blog/diagram_1700000000.png'))
        ->and($legacy->reading_time)->toEqual(7)
        ->and(DB::table('blogs')->find($untouchedId)->details)->toBe($untouchedDetails);
});
