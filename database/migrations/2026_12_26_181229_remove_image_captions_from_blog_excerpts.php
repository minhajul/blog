<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Rebuilds the stored excerpt of posts with editor images, which used to include each image's file name and size.
     */
    public function up(): void
    {
        DB::table('blogs')
            ->select(['id', 'details'])
            ->where('details', 'like', '%attachment__caption%')
            ->chunkById(100, function (Collection $blogs): void {
                foreach ($blogs as $blog) {
                    DB::table('blogs')
                        ->where('id', $blog->id)
                        ->update(['excerpt' => $this->excerptFor($blog->details)]);
                }
            });
    }

    /**
     * Build the plain-text excerpt of a post body without its image captions, limited to 200 characters.
     *
     * Kept inline, rather than calling the Blog model, so the backfill stays stable if the model changes later.
     */
    private function excerptFor(string $details): string
    {
        $withoutCaptions = (string) preg_replace('~<figcaption\b[^>]*\battachment__caption\b.*?</figcaption>~is', ' ', $details);
        $spacedHtml = (string) preg_replace('~<(?:br|/(?:p|div|h[1-6]|li|blockquote|pre|figure|figcaption|tr|td|th))\b[^>]*>~i', '$0 ', $withoutCaptions);
        $text = html_entity_decode(strip_tags($spacedHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return Str::limit(Str::squish($text), 200);
    }
};
