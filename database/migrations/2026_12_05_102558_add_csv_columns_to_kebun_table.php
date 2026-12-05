<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kebun', function (Blueprint $table) {
            $table->decimal('kebun_sukarela', 16, 4)->nullable()->after('kebun_luas_ha');
            $table->decimal('kebun_sepihak', 16, 4)->nullable()->after('kebun_sukarela');
            $table->decimal('kebun_luas_sitaan_satgas_pkh', 16, 4)->nullable()->after('kebun_sepihak');
            $table->decimal('kebun_inti', 16, 4)->nullable()->after('kebun_luas_sitaan_satgas_pkh');
            $table->decimal('kebun_plasma', 16, 4)->nullable()->after('kebun_inti');
            $table->decimal('kebun_masyarakat', 16, 4)->nullable()->after('kebun_plasma');
            $table->decimal('kebun_areal_tanam', 16, 4)->nullable()->after('kebun_masyarakat');
            $table->decimal('kebun_area_hutan', 16, 4)->nullable()->after('kebun_areal_tanam');
            $table->decimal('kebun_lahan_terbuka_belukar', 16, 4)->nullable()->after('kebun_area_hutan');
            $table->decimal('kebun_emplasemen', 16, 4)->nullable()->after('kebun_lahan_terbuka_belukar');
            $table->decimal('kebun_areal_non_tanam', 16, 4)->nullable()->after('kebun_emplasemen');
            $table->decimal('kebun_total_areal', 16, 4)->nullable()->after('kebun_areal_non_tanam');
            $table->decimal('kebun_luas_dikelola', 16, 4)->nullable()->after('kebun_total_areal');
            $table->string('kebun_keterangan', 500)->nullable()->after('kebun_luas_dikelola');
        });
    }

    public function down(): void
    {
        Schema::table('kebun', function (Blueprint $table) {
            $table->dropColumn([
                'kebun_sukarela',
                'kebun_sepihak',
                'kebun_luas_sitaan_satgas_pkh',
                'kebun_inti',
                'kebun_plasma',
                'kebun_masyarakat',
                'kebun_areal_tanam',
                'kebun_area_hutan',
                'kebun_lahan_terbuka_belukar',
                'kebun_emplasemen',
                'kebun_areal_non_tanam',
                'kebun_total_areal',
                'kebun_luas_dikelola',
                'kebun_keterangan',
            ]);
        });
    }
};
