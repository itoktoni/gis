<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Koreksi pemetaan KT 8732 UB: "Supriyanto" di daftar = "Suprianto" di users. */
return new class extends Migration
{
    public function up(): void
    {
        $userId = DB::table('users')->where('name', 'Suprianto')->value('id');
        if ($userId) {
            DB::table('bbm_kendaraan')->where('bbm_kendaraan_plat', 'KT 8732 UB')
                ->update(['bbm_kendaraan_user_id' => $userId, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        DB::table('bbm_kendaraan')->where('bbm_kendaraan_plat', 'KT 8732 UB')
            ->update(['bbm_kendaraan_user_id' => null]);
    }
};
