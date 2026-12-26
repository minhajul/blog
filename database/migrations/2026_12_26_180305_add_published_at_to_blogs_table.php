<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The real publish date of existing posts was never stored. The closest record is subscribers_notified_at,
     * which is set the first time a post is published (and equals created_at for posts that were already out when
     * that column was added). Published posts without it keep their creation date; other posts stay undated.
     */
    public function up(): void
    {
        Schema::table('blogs', function (Blueprint $table) {
            $table->timestamp('published_at')->nullable()->after('subscribers_notified_at');
            $table->index(['status', 'published_at']);
        });

        DB::table('blogs')
            ->whereNotNull('subscribers_notified_at')
            ->update(['published_at' => DB::raw('subscribers_notified_at')]);

        DB::table('blogs')
            ->where('status', 'published')
            ->whereNull('published_at')
            ->update(['published_at' => DB::raw('created_at')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('blogs', function (Blueprint $table) {
            $table->dropIndex(['status', 'published_at']);
            $table->dropColumn('published_at');
        });
    }
};
