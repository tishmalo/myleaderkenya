<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The site's own social accounts and pages, shown on the home page.
        Schema::create('system_socials', function (Blueprint $table) {
            $table->id();
            $table->string('platform', 40);
            $table->string('label', 60);
            $table->string('url', 500)->nullable();
            $table->boolean('is_active')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['is_active', 'sort_order']);
        });

        // The usual platforms, waiting for their links; nothing shows until a link is added and switched on.
        $now = now();
        foreach (config('socials.defaults', []) as $i => $platform) {
            DB::table('system_socials')->insert([
                'platform' => $platform,
                'label' => config("socials.platforms.$platform.label", ucfirst($platform)),
                'url' => null,
                'is_active' => false,
                'sort_order' => $i + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('system_socials');
    }
};
