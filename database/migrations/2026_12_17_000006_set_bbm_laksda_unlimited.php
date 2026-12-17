<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** KH 1323 YC (Laksda TNI Purn. Bambang Sugiarto) juga unlimited. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('bbm_kendaraan')->where('bbm_kendaraan_plat', 'KH 1323 YC')
            ->update(['bbm_kendaraan_unlimited' => true]);
    }

    public function down(): void
    {
        DB::table('bbm_kendaraan')->where('bbm_kendaraan_plat', 'KH 1323 YC')
            ->update(['bbm_kendaraan_unlimited' => false]);
    }
};
