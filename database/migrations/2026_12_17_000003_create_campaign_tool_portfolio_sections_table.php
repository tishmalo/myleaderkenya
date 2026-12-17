<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The sections a showcase tool's portfolio is shown in, defined by the admin
 * and picked from a list when a website is added. Filled from the sections
 * websites already use; a showcase with none starts with a few common ones.
 */
return new class extends Migration
{
    private const UNIQUE = 'ctps_tool_name_unique';

    private const DEFAULTS = ['Presidential campaigns', 'Governor campaigns', 'MP & MCA campaigns', 'Party websites'];

    public function up(): void
    {
        if (! Schema::hasTable('campaign_tool_portfolio_sections')) {
            Schema::create('campaign_tool_portfolio_sections', function (Blueprint $table) {
                $table->id();
                $table->foreignId('campaign_tool_id')->constrained()->cascadeOnDelete();
                $table->string('name', 80);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
                $table->unique(['campaign_tool_id', 'name'], self::UNIQUE);
            });
        }

        $toolIds = DB::table('campaign_tools')->where('is_showcase', true)->pluck('id')
            ->merge(DB::table('campaign_tool_portfolio_items')->distinct()->pluck('campaign_tool_id'))
            ->unique();

        foreach ($toolIds as $toolId) {
            if (DB::table('campaign_tool_portfolio_sections')->where('campaign_tool_id', $toolId)->exists()) {
                continue;
            }

            $names = DB::table('campaign_tool_portfolio_items')->where('campaign_tool_id', $toolId)
                ->orderBy('sort_order')->orderBy('id')->pluck('section')->unique()->values();

            foreach (($names->isEmpty() ? collect(self::DEFAULTS) : $names) as $order => $name) {
                DB::table('campaign_tool_portfolio_sections')->insert([
                    'campaign_tool_id' => $toolId,
                    'name' => $name,
                    'sort_order' => $order + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_tool_portfolio_sections');
    }
};
