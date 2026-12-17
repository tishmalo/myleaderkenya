<?php

use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const PERMISSIONS = [
        ['funding.view', 'View aspirant funding'],
        ['funding.manage', 'Activate and pause aspirant funding'],
        ['funding.withdrawals', 'Approve and pay aspirant withdrawals'],
        ['funding.charges', 'Manage contribution charges'],
    ];

    public function up(): void
    {
        // One row per aspirant that may receive contributions through the
        // platform kitty. The admin switches it on; the aspirant may ask.
        Schema::create('aspirant_funding_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('requested')->index(); // requested|active|paused|closed
            $table->text('pitch')->nullable();
            $table->unsignedInteger('goal_amount')->nullable();
            $table->string('admin_note', 500)->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('requested_at')->nullable();
            $table->foreignId('activated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('activated_at')->nullable();
            $table->timestamps();
        });

        // Charges the platform keeps from every contribution, set by the admin.
        Schema::create('funding_charges', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('type', 10); // percent|fixed
            $table->decimal('value', 10, 2);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('aspirant_contributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference', 40)->unique();      // sent to OneKitty as external_ref
            $table->string('tracking_token', 64)->unique(); // the contributor's private tracking link
            $table->string('contributor_name', 120);
            $table->string('contributor_phone', 20);
            $table->string('contributor_email')->nullable();
            $table->boolean('is_anonymous')->default(false);
            $table->string('message', 500)->nullable();
            $table->string('channel', 20);                  // mpesa|airtel|tkash|checkout
            $table->decimal('amount', 12, 2);
            $table->decimal('fees_total', 12, 2)->default(0);
            $table->decimal('net_amount', 12, 2)->default(0);
            $table->json('fee_breakdown')->nullable();
            $table->string('currency', 3)->default('KES');
            $table->string('status', 20)->default('pending')->index(); // pending|paid|failed
            $table->string('payment_ref')->nullable()->index();
            $table->string('transaction_code')->nullable();
            $table->string('result_desc')->nullable();
            $table->decimal('gateway_charges', 12, 2)->nullable();
            $table->string('checkout_url', 500)->nullable();
            $table->json('gateway_response')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();

            $table->index(['candidate_id', 'status']);
        });

        // Money the aspirant takes out. Every withdrawal states its use.
        Schema::create('aspirant_withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('usage_category', 40);
            $table->text('usage_description');
            $table->string('payout_method', 20); // mpesa|bank
            $table->string('payout_account', 255);
            $table->string('status', 20)->default('pending')->index(); // pending|approved|rejected|paid|cancelled
            $table->string('admin_note', 500)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('payout_reference', 120)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['candidate_id', 'status']);
        });

        Schema::create('aspirant_withdrawal_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aspirant_withdrawal_id')->constrained()->cascadeOnDelete();
            $table->string('file_path')->nullable();
            $table->string('original_name')->nullable();
            $table->string('note', 500)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Which contribution paid for which withdrawal (oldest money first),
        // so a contributor can follow exactly how their money was used.
        Schema::create('contribution_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aspirant_contribution_id')->constrained()->cascadeOnDelete();
            $table->foreignId('aspirant_withdrawal_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->timestamps();

            $table->index('aspirant_withdrawal_id');
        });

        DB::table('funding_charges')->insert([
            'name' => 'Platform fee',
            'type' => 'percent',
            'value' => 12,
            'is_active' => true,
            'sort_order' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->addPermissions();
    }

    public function down(): void
    {
        if (Schema::hasTable('permissions')) {
            $ids = DB::table('permissions')->whereIn('name', array_column(self::PERMISSIONS, 0))->pluck('id');
            DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }

        Schema::dropIfExists('contribution_allocations');
        Schema::dropIfExists('aspirant_withdrawal_receipts');
        Schema::dropIfExists('aspirant_withdrawals');
        Schema::dropIfExists('aspirant_contributions');
        Schema::dropIfExists('funding_charges');
        Schema::dropIfExists('aspirant_funding_accounts');
    }

    private function addPermissions(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        $now = now();
        $sortOrder = (int) DB::table('permissions')->max('sort_order');

        foreach (self::PERMISSIONS as $index => [$name, $label]) {
            DB::table('permissions')->updateOrInsert(
                ['name' => $name],
                ['label' => $label, 'group' => 'Aspirant Funding', 'sort_order' => $sortOrder + $index + 1, 'created_at' => $now, 'updated_at' => $now]
            );
        }

        $roleIds = DB::table('roles')->whereIn('name', [Role::SUPERADMIN, Role::ADMIN])->pluck('id');
        $permissionIds = DB::table('permissions')->whereIn('name', array_column(self::PERMISSIONS, 0))->pluck('id');

        foreach ($roleIds as $roleId) {
            foreach ($permissionIds as $permissionId) {
                DB::table('permission_role')->updateOrInsert(
                    ['role_id' => $roleId, 'permission_id' => $permissionId],
                    ['created_at' => $now, 'updated_at' => $now]
                );
            }
        }
    }
};
