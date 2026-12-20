<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Rewrite broken "<host>/blog/<file>" editor image URLs in post bodies to their public disk URL.
     *
     * Uses the query builder so model events (and the reading time recalculation) are not triggered.
     */
    public function up(): void
    {
        DB::table('blogs')
            ->select(['id', 'details'])
            ->chunkById(100, function (Collection $blogs): void {
                foreach ($blogs as $blog) {
                    $details = (string) $blog->details;
                    $repairedDetails = $this->repairLegacyImageUrls($details);

                    if ($repairedDetails !== $details) {
                        DB::table('blogs')
                            ->where('id', $blog->id)
                            ->update(['details' => $repairedDetails]);
                    }
                }
            });
    }

    /**
     * Reverse the migrations.
     *
     * Intentionally a no-op: the old URLs pointed at a path that was never served, so restoring them
     * would only break the images again, and the original host of each URL is not recorded.
     */
    public function down(): void
    {
        //
    }

    /**
     * Point editor images saved by the old upload endpoint at the public disk.
     *
     * That endpoint stored images on the public disk under "blog/" but linked them as "<host>/blog/<file>",
     * a path nothing serves. A URL whose path is exactly "/blog/<file>" (absolute on any host, or relative)
     * is rewritten to the public disk URL only when that file exists on the disk, so other "/blog/" links
     * are left alone. JSON-escaped slashes (as in Trix's data-trix-attachment) are kept escaped, and any
     * query string or fragment is preserved. Running it on already repaired HTML changes nothing.
     */
    public function repairLegacyImageUrls(string $details): string
    {
        $pattern = <<<'REGEX'
            ~
            (?: https?:(?:\\?/){2}[^\s"'<>/\\?#&]+   # an absolute URL's scheme and host, slashes maybe JSON-escaped
              | (?<=["'=(;])                         # or a relative URL starting an attribute or JSON value
            )
            \\?/blog\\?/
            (?<file>[^"'<>?#&\\/\r\n\t]++)           # the file name, possibly URL-encoded or with spaces
            (?!\\?/)                                 # and nothing deeper, so "/blog/<dir>/..." is not a match
            ~x
            REGEX;

        $disk = Storage::disk('public');

        return (string) preg_replace_callback($pattern, function (array $matches) use ($disk): string {
            $file = $matches['file'];
            $decodedFile = rawurldecode($file);

            if (Str::contains($decodedFile, ['/', '\\'])) {
                return $matches[0];
            }

            if (! $disk->fileExists('blog/'.$decodedFile) && ! $disk->fileExists('blog/'.$file)) {
                return $matches[0];
            }

            $url = $disk->url('blog/'.$file);

            return str_contains($matches[0], '\/') ? str_replace('/', '\/', $url) : $url;
        }, $details);
    }
};
