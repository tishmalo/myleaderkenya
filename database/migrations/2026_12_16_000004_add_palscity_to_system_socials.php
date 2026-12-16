<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Palscity joins the ready-made socials, with palscity.com filled in and switched off
    // until an admin checks the link and ticks Show.
    public function up(): void
    {
        $row = DB::table('system_socials')->where('platform', 'palscity')->first();
        if ($row) {
            if (blank($row->url)) {
                DB::table('system_socials')->where('id', $row->id)->update(['url' => 'https://palscity.com', 'updated_at' => now()]);
            }

            return;
        }

        DB::table('system_socials')->insert([
            'platform' => 'palscity',
            'label' => 'Palscity',
            'url' => 'https://palscity.com',
            'is_active' => false,
            'sort_order' => (int) DB::table('system_socials')->max('sort_order') + 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('system_socials')->where('platform', 'palscity')->delete();
    }
};
