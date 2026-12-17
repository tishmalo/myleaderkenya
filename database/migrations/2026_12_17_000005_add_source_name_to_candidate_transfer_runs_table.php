<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('candidate_transfer_runs', 'source_name')) {
            return;
        }

        Schema::table('candidate_transfer_runs', function (Blueprint $table) {
            // Imports only: the name of the file the admin uploaded, for the audit log.
            $table->string('source_name')->nullable()->after('source_path');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('candidate_transfer_runs', 'source_name')) {
            return;
        }

        Schema::table('candidate_transfer_runs', function (Blueprint $table) {
            $table->dropColumn('source_name');
        });
    }
};
