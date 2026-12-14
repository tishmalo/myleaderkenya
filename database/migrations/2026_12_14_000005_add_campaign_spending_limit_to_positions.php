<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('positions', function (Blueprint $table) {
            // The most an aspirant for this position may spend on a campaign
            // under the election campaign financing rules, set by an admin.
            $table->decimal('campaign_spending_limit', 15, 2)->nullable()->after('sort_order');
        });
    }

    public function down(): void
    {
        Schema::table('positions', function (Blueprint $table) {
            $table->dropColumn('campaign_spending_limit');
        });
    }
};
