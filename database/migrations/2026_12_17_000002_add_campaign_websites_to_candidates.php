<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An aspirant's campaign website, shown on their profile, and the live link
 * of a website the team built from a request (which fills the aspirant's in).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('candidates', 'website_url')) {
            Schema::table('candidates', function (Blueprint $table) {
                $table->string('website_url', 500)->nullable();
            });
        }

        if (! Schema::hasColumn('campaign_website_requests', 'live_url')) {
            Schema::table('campaign_website_requests', function (Blueprint $table) {
                $table->string('live_url', 500)->nullable()->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('campaign_website_requests', 'live_url')) {
            Schema::table('campaign_website_requests', fn (Blueprint $table) => $table->dropColumn('live_url'));
        }
        if (Schema::hasColumn('candidates', 'website_url')) {
            Schema::table('candidates', fn (Blueprint $table) => $table->dropColumn('website_url'));
        }
    }
};
