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
     * Posts that are already published or archived have been out before, so they are marked as
     * already sent: subscribers are only emailed about posts published for the first time from now on.
     */
    public function up(): void
    {
        Schema::table('blogs', function (Blueprint $table) {
            $table->timestamp('subscribers_notified_at')->nullable()->after('hit_count');
        });

        DB::table('blogs')
            ->whereIn('status', ['published', 'archived'])
            ->update(['subscribers_notified_at' => DB::raw('created_at')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('blogs', function (Blueprint $table) {
            $table->dropColumn('subscribers_notified_at');
        });
    }
};
