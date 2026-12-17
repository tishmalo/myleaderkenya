<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keep the M-Pesa / OneKitty STK request ID so callbacks and status checks
 * can be matched to a contribution by it as well as by our reference.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aspirant_contributions', function (Blueprint $table): void {
            $table->string('checkout_request_id', 100)->nullable()->after('payment_ref')->index();
        });

        // Fill it in for contributions already started, from the stored
        // OneKitty response.
        DB::table('aspirant_contributions')
            ->whereNull('checkout_request_id')
            ->whereNotNull('gateway_response')
            ->orderBy('id')
            ->each(function ($row): void {
                $response = json_decode((string) $row->gateway_response, true);
                $id = data_get($response, 'request.data.checkout_request_id')
                    ?: data_get($response, 'request.data.checkout_data.checkout_request_id');

                if (is_string($id) && $id !== '') {
                    DB::table('aspirant_contributions')->where('id', $row->id)->update(['checkout_request_id' => mb_substr($id, 0, 100)]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('aspirant_contributions', function (Blueprint $table): void {
            $table->dropIndex(['checkout_request_id']);
            $table->dropColumn('checkout_request_id');
        });
    }
};
