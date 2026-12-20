<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('blogs', function (Blueprint $table) {
            $table->unsignedSmallInteger('reading_time')->default(1)->after('details');

            // The composite index also serves every query the single-column status index did.
            $table->index(['status', 'hit_count']);
            $table->dropIndex(['status']);
        });

        DB::table('blogs')
            ->select(['id', 'details'])
            ->chunkById(100, function (Collection $blogs): void {
                foreach ($blogs as $blog) {
                    DB::table('blogs')
                        ->where('id', $blog->id)
                        ->update(['reading_time' => $this->readingTimeFor((string) $blog->details)]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('blogs', function (Blueprint $table) {
            $table->index('status');
            $table->dropIndex(['status', 'hit_count']);
            $table->dropColumn('reading_time');
        });
    }

    /**
     * Estimate the reading time in minutes, assuming 200 words per minute.
     *
     * Kept inline, rather than calling the Blog model, so the backfill stays stable if the model changes later.
     */
    private function readingTimeFor(string $details): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags($details)) / 200));
    }
};
