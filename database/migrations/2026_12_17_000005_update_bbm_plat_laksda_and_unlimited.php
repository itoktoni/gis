<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * - Laksda TNI Purn. Bambang Sugiarto: plat KH 1323 YC (sebelumnya kosong).
 * - Kendaraan unlimited: pemakaian tetap dicatat & dilaporkan, tanpa batas jatah.
 */
return new class extends Migration
{
    private const UNLIMITED_PLATS = [
        'KH 1323 YC', 'KH 1966 YC', 'KH 1104 TT', 'DA 1755 WB', 'KH 8416 TD',
        'KH 8268 TD', 'B 9515 TBC', 'KH 8537 TD', 'KH 8573 TD',
        'KH 1025 TW', 'B 1693 VFK', 'W 1280 SC', // Mobil Pool 1-3
    ];

    public function up(): void
    {
        Schema::table('bbm_kendaraan', function (Blueprint $table) {
            $table->boolean('bbm_kendaraan_unlimited')->default(false)->after('bbm_kendaraan_jatah');
        });

        DB::table('bbm_kendaraan')
            ->where('bbm_kendaraan_nama', 'Laksda TNI Purn. Bambang Sugiarto')
            ->update(['bbm_kendaraan_plat' => 'KH 1323 YC']);

        DB::table('bbm_kendaraan')->whereIn('bbm_kendaraan_plat', self::UNLIMITED_PLATS)
            ->update(['bbm_kendaraan_unlimited' => true]);
    }

    public function down(): void
    {
        DB::table('bbm_kendaraan')
            ->where('bbm_kendaraan_nama', 'Laksda TNI Purn. Bambang Sugiarto')
            ->update(['bbm_kendaraan_plat' => '-']);

        Schema::table('bbm_kendaraan', function (Blueprint $table) {
            $table->dropColumn('bbm_kendaraan_unlimited');
        });
    }
};
