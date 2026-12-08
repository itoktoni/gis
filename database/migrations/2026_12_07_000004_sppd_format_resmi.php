<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sppd', function (Blueprint $table) {
            $table->string('sppd_pejabat')->nullable()->after('sppd_tempat_tujuan');
            $table->string('sppd_penandatangan')->nullable()->after('sppd_pejabat');
            $table->string('sppd_jabatan_ttd')->nullable()->after('sppd_penandatangan');
            $table->string('sppd_tempat_keluar', 100)->nullable()->after('sppd_jabatan_ttd');
        });

        Schema::table('sppd_peserta', function (Blueprint $table) {
            $table->unsignedInteger('sppd_peserta_uang_harian')->default(0)->after('sppd_peserta_tarif_harian');
            $table->unsignedInteger('sppd_peserta_uang_makan')->default(0)->after('sppd_peserta_uang_harian');
            $table->unsignedInteger('sppd_peserta_uang_penginapan')->default(0)->after('sppd_peserta_uang_makan');
        });
    }

    public function down(): void
    {
        Schema::table('sppd_peserta', function (Blueprint $table) {
            $table->dropColumn(['sppd_peserta_uang_harian', 'sppd_peserta_uang_makan', 'sppd_peserta_uang_penginapan']);
        });
        Schema::table('sppd', function (Blueprint $table) {
            $table->dropColumn(['sppd_pejabat', 'sppd_penandatangan', 'sppd_jabatan_ttd', 'sppd_tempat_keluar']);
        });
    }
};
