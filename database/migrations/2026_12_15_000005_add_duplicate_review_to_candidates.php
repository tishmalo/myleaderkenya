<?php

use App\Models\Candidate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('candidates', function (Blueprint $table) {
            // The name folded to lower case with punctuation and extra spaces
            // removed: aspirants sharing it are listed as possible duplicates.
            $table->string('name_key', 191)->nullable()->index();
            // Set when an admin marks a same-name group as different people.
            $table->timestamp('duplicate_reviewed_at')->nullable();
        });

        Schema::create('candidate_merges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kept_candidate_id')->nullable()->constrained('candidates')->nullOnDelete();
            // The merged-away record no longer exists; keep enough to redirect its old links.
            $table->unsignedBigInteger('merged_candidate_id')->index();
            $table->string('merged_name');
            $table->string('merged_slug')->nullable()->index();
            $table->json('moved')->nullable();
            $table->foreignId('merged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('candidate_transfer_runs', function (Blueprint $table) {
            $table->unsignedInteger('duplicate_count')->default(0)->after('skipped_count');
        });

        DB::table('candidates')->select(['id', 'name'])->orderBy('id')->chunkById(500, function ($rows) {
            foreach ($rows as $row) {
                DB::table('candidates')->where('id', $row->id)->update(['name_key' => Candidate::nameKey((string) $row->name)]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('candidate_transfer_runs', function (Blueprint $table) {
            $table->dropColumn('duplicate_count');
        });
        Schema::dropIfExists('candidate_merges');
        Schema::table('candidates', function (Blueprint $table) {
            $table->dropIndex(['name_key']);
            $table->dropColumn(['name_key', 'duplicate_reviewed_at']);
        });
    }
};
