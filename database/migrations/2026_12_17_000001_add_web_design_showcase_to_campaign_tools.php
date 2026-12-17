<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A campaign tool can be a showcase: its page leads with banners of past
 * work and lists portfolio websites by section, and it is listed first.
 * Adds the "Campaign Websites & Web Design" service as that showcase.
 */
return new class extends Migration
{
    public const SLUG = 'campaign-websites-web-design';

    private const INDEX = 'ctpi_tool_active_sort_index';

    public function up(): void
    {
        // Each step checks first, so a run that stopped part way (MySQL once
        // refused the index name as too long) can simply be run again.
        if (! Schema::hasColumn('campaign_tools', 'is_showcase')) {
            Schema::table('campaign_tools', function (Blueprint $table) {
                $table->boolean('is_showcase')->default(false)->after('status');
            });
        }

        if (! Schema::hasTable('campaign_tool_portfolio_items')) {
            Schema::create('campaign_tool_portfolio_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('campaign_tool_id')->constrained()->cascadeOnDelete();
                $table->string('section', 80);
                $table->string('title', 150);
                $table->string('website_url', 500);
                $table->string('description', 500)->nullable();
                $table->string('preview_image')->nullable();
                $table->boolean('in_banner')->default(false);
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        // MySQL allows index names of up to 64 characters; Laravel's default here is longer.
        if (! Schema::hasIndex('campaign_tool_portfolio_items', self::INDEX)) {
            Schema::table('campaign_tool_portfolio_items', function (Blueprint $table) {
                $table->index(['campaign_tool_id', 'is_active', 'sort_order'], self::INDEX);
            });
        }

        if (! DB::table('campaign_tools')->where('slug', self::SLUG)->exists()) {
            DB::table('campaign_tools')->insert([
                'title' => 'Campaign Websites & Web Design',
                'slug' => self::SLUG,
                'nav_label' => 'Campaign Websites & Web Design',
                'excerpt' => 'Professional campaign websites for Kenya 2027 aspirants, designed, built and hosted for you. Browse the sites we have made.',
                'content' => "Your campaign website is where voters, supporters and the media meet you online.\n\nWe design and build fast, mobile-friendly campaign websites with your manifesto, news, events, photo and video galleries, volunteer sign-up and contribution links, and we keep them running through the campaign.\n\nOpen any website below to see it full screen, then minimise it to compare it with the others.",
                'meta_title' => 'Campaign Websites & Web Design for Kenya 2027 Aspirants',
                'meta_description' => 'Campaign websites and web design for Kenya 2027 aspirants: see our portfolio of political campaign websites and request yours.',
                'status' => 'published',
                'is_showcase' => true,
                'sort_order' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('campaign_tools')->where('slug', self::SLUG)->delete();
        Schema::dropIfExists('campaign_tool_portfolio_items');
        if (Schema::hasColumn('campaign_tools', 'is_showcase')) {
            Schema::table('campaign_tools', function (Blueprint $table) {
                $table->dropColumn('is_showcase');
            });
        }
    }
};
