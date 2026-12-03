<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kunjungan', function (Blueprint $table) {
            if (! Schema::hasColumn('kunjungan', 'kunjungan_keterangan')) {
                // Keterangan kegiatan titik kunjungan, mis. "melakukan pruning B45".
                $table->text('kunjungan_keterangan')->nullable()->after('kunjungan_nama');
            }
        });

        Schema::table('checkin', function (Blueprint $table) {
            if (! Schema::hasColumn('checkin', 'checkin_keterangan')) {
                // Keterangan kegiatan saat check-in (diisi dari HP), mis. "melakukan pruning B45".
                $table->text('checkin_keterangan')->nullable()->after('address');
            }
        });
    }

    public function down(): void
    {
        Schema::table('kunjungan', function (Blueprint $table) {
            if (Schema::hasColumn('kunjungan', 'kunjungan_keterangan')) {
                $table->dropColumn('kunjungan_keterangan');
            }
        });

        Schema::table('checkin', function (Blueprint $table) {
            if (Schema::hasColumn('checkin', 'checkin_keterangan')) {
                $table->dropColumn('checkin_keterangan');
            }
        });
    }
};
