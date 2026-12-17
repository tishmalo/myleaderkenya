<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One run of "Scan database" on the Duplicates page. Only the latest is kept.
        Schema::create('candidate_duplicate_scans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('checked_count')->default(0);
            $table->unsignedInteger('group_count')->default(0);
            // Things the admin should know, e.g. a phone number shared so widely it looks like a placeholder.
            $table->json('notes')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        // Aspirants the scan thinks are the same person, and why.
        Schema::create('candidate_duplicate_scan_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scan_id')->constrained('candidate_duplicate_scans')->cascadeOnDelete();
            $table->json('reasons');
            // Higher for stronger evidence (a shared phone or email beats similar spelling).
            $table->unsignedSmallInteger('score')->default(0);
            $table->timestamp('dismissed_at')->nullable();
            $table->timestamps();
            $table->index(['scan_id', 'dismissed_at', 'score']);
        });

        // Named "member_id", not candidate_id, so merging never re-points these rows.
        Schema::create('candidate_duplicate_scan_members', function (Blueprint $table) {
            $table->foreignId('group_id')->constrained('candidate_duplicate_scan_groups')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('candidates')->cascadeOnDelete();
            $table->primary(['group_id', 'member_id']);
            $table->index('member_id');
        });

        // Two aspirants an admin said are different people: later scans never pair them again.
        Schema::create('candidate_distinct_pairs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('first_id')->constrained('candidates')->cascadeOnDelete();
            $table->foreignId('second_id')->constrained('candidates')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['first_id', 'second_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidate_distinct_pairs');
        Schema::dropIfExists('candidate_duplicate_scan_members');
        Schema::dropIfExists('candidate_duplicate_scan_groups');
        Schema::dropIfExists('candidate_duplicate_scans');
    }
};
