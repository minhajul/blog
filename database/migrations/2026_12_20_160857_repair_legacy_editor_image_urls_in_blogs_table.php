<?php

declare(strict_types=1);

use App\Models\Blog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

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
                    $repairedDetails = Blog::repairLegacyImageUrls($details);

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
};
