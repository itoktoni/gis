<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sppd', function (Blueprint $table) {
            $table->id('sppd_id');
            $table->unsignedBigInteger('sppd_id_surat')->nullable();
            $table->unsignedBigInteger('sppd_id_divisi')->nullable();
            $table->string('sppd_nomor')->unique();
            $table->date('sppd_tanggal');
            $table->date('sppd_tgl_berangkat');
            $table->date('sppd_tgl_kembali');
            $table->unsignedInteger('sppd_lama_hari');
            $table->string('sppd_maksud', 2000);
            $table->string('sppd_tempat_tujuan');
            $table->string('sppd_keterangan')->nullable();
            $table->unsignedInteger('sppd_tarif_harian');
            $table->unsignedInteger('sppd_revisi_no')->default(0);
            $table->string('sppd_status', 20)->default('berjalan');
            $table->timestamps();
        });

        Schema::create('sppd_peserta', function (Blueprint $table) {
            $table->id('sppd_peserta_id');
            $table->unsignedBigInteger('sppd_peserta_id_sppd');
            $table->unsignedBigInteger('sppd_peserta_id_user');
            $table->string('sppd_peserta_suffix', 5);
            $table->date('sppd_peserta_tgl_berangkat');
            $table->date('sppd_peserta_tgl_kembali');
            $table->date('sppd_peserta_aktual_berangkat')->nullable();
            $table->date('sppd_peserta_aktual_kembali')->nullable();
            $table->text('sppd_peserta_hasil')->nullable();
            $table->unsignedInteger('sppd_peserta_tarif_harian');
            $table->unsignedBigInteger('sppd_peserta_biaya')->nullable();
            $table->string('sppd_peserta_status', 20)->default('dinas');
            $table->text('sppd_peserta_catatan')->nullable();
            $table->string('sppd_peserta_bukti')->nullable();
            $table->timestamp('sppd_peserta_dibayar_at')->nullable();
            $table->timestamps();

            $table->foreign('sppd_peserta_id_sppd', 'fk_peserta_sppd')
                ->references('sppd_id')->on('sppd')->cascadeOnDelete();
            $table->unique(['sppd_peserta_id_sppd', 'sppd_peserta_id_user'], 'uq_peserta_sppd_user');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sppd_peserta');
        Schema::dropIfExists('sppd');
    }
};
