<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('blogs', function (Blueprint $table) {
            $table->string('excerpt')->default('')->after('details');
        });

        DB::table('blogs')
            ->select(['id', 'details'])
            ->chunkById(100, function (Collection $blogs): void {
                foreach ($blogs as $blog) {
                    DB::table('blogs')
                        ->where('id', $blog->id)
                        ->update(['excerpt' => $this->excerptFor((string) $blog->details)]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('blogs', function (Blueprint $table) {
            $table->dropColumn('excerpt');
        });
    }

    /**
     * Build the plain-text excerpt of a post body: tags stripped, entities decoded, whitespace squished, limited to 200 characters.
     *
     * A space is added after line breaks and closing block tags so words from adjacent paragraphs do not run together.
     * Kept inline, rather than calling the Blog model, so the backfill stays stable if the model changes later.
     */
    private function excerptFor(string $details): string
    {
        $spacedHtml = (string) preg_replace('~<(?:br|/(?:p|div|h[1-6]|li|blockquote|pre|figure|figcaption|tr|td|th))\b[^>]*>~i', '$0 ', $details);
        $text = html_entity_decode(strip_tags($spacedHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return Str::limit(Str::squish(str_replace("\u{00A0}", ' ', $text)), 200);
    }
};
