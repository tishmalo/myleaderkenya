<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Admin-set fees on aspirant withdrawals (charges now say whether they apply
 * to contributions or withdrawals), and a log of every call to the OneKitty
 * callback URL so admins can see whether OneKitty is reaching the site.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('funding_charges', function (Blueprint $table): void {
            $table->string('applies_to', 20)->default('contribution')->after('name')->index();
        });

        Schema::table('aspirant_withdrawals', function (Blueprint $table): void {
            $table->decimal('fees_total', 12, 2)->default(0)->after('amount');
            $table->json('fee_breakdown')->nullable()->after('fees_total');
            $table->decimal('net_amount', 12, 2)->nullable()->after('fee_breakdown');
        });

        // Withdrawals made before fees existed pay out in full.
        DB::table('aspirant_withdrawals')->whereNull('net_amount')->update(['net_amount' => DB::raw('amount')]);

        Schema::create('onekitty_callback_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('result', 30)->index();
            $table->string('reference', 120)->nullable()->index();
            $table->string('result_code', 20)->nullable();
            $table->foreignId('aspirant_contribution_id')->nullable()->constrained('aspirant_contributions')->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('onekitty_callback_logs');

        Schema::table('aspirant_withdrawals', function (Blueprint $table): void {
            $table->dropColumn(['fees_total', 'fee_breakdown', 'net_amount']);
        });

        Schema::table('funding_charges', function (Blueprint $table): void {
            $table->dropIndex(['applies_to']);
            $table->dropColumn('applies_to');
        });
    }
};
