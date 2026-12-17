<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Background pictures for the home page banner, uploaded by an admin. Until
 * one is switched on the home page keeps its built-in pictures.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hero_banners')) {
            return;
        }

        Schema::create('hero_banners', function (Blueprint $table) {
            $table->id();
            $table->string('image_path');
            $table->string('alt_text', 150)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hero_banners');
    }
};
