<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('candidate_transfer_runs', function (Blueprint $table) {
            // Exports only: whether each row carries the aspirant's photo.
            $table->boolean('include_images')->default(true)->after('filters');
        });
    }

    public function down(): void
    {
        Schema::table('candidate_transfer_runs', function (Blueprint $table) {
            $table->dropColumn('include_images');
        });
    }
};
