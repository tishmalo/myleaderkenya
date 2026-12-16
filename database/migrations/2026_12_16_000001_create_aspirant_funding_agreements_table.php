<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The good-conduct and funds-use agreement an aspirant signs when
        // asking for contributions. The signed text is kept as signed.
        Schema::create('aspirant_funding_agreements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('funding_account_id')->nullable()->constrained('aspirant_funding_accounts')->nullOnDelete();
            $table->string('version', 20);
            $table->string('signed_name', 120);
            $table->timestamp('signed_at');
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->char('content_hash', 64);
            $table->longText('body');
            $table->timestamps();

            $table->index(['candidate_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aspirant_funding_agreements');
    }
};
