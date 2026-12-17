<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hapus field SPBU. Tambah alur struk: upload struk, verifikasi SDM,
 * struk asli diterima, catatan, dan bukti PDF bertanda tangan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bbm_pengambilan', function (Blueprint $table) {
            $table->dropColumn('bbm_pengambilan_tempat');

            $table->string('bbm_pengambilan_struk', 255)->nullable()->after('bbm_pengambilan_keterangan');
            $table->string('bbm_pengambilan_status', 20)->default('menunggu')->after('bbm_pengambilan_struk');
            $table->boolean('bbm_pengambilan_struk_diterima')->default(false)->after('bbm_pengambilan_status');
            $table->unsignedBigInteger('bbm_pengambilan_verified_by')->nullable()->after('bbm_pengambilan_struk_diterima');
            $table->foreign('bbm_pengambilan_verified_by')->references('id')->on('users')->nullOnDelete();
            $table->timestamp('bbm_pengambilan_verified_at')->nullable()->after('bbm_pengambilan_verified_by');
            $table->text('bbm_pengambilan_catatan')->nullable()->after('bbm_pengambilan_verified_at');
            $table->string('bbm_pengambilan_bukti_pdf', 255)->nullable()->after('bbm_pengambilan_catatan');
            $table->string('bbm_pengambilan_signature_id', 64)->nullable()->after('bbm_pengambilan_bukti_pdf');
            $table->string('bbm_pengambilan_qr_signature_id', 64)->nullable()->after('bbm_pengambilan_signature_id');
        });
    }

    public function down(): void
    {
        Schema::table('bbm_pengambilan', function (Blueprint $table) {
            $table->dropForeign(['bbm_pengambilan_verified_by']);
            $table->dropColumn([
                'bbm_pengambilan_qr_signature_id',
                'bbm_pengambilan_signature_id',
                'bbm_pengambilan_bukti_pdf',
                'bbm_pengambilan_catatan',
                'bbm_pengambilan_verified_at',
                'bbm_pengambilan_verified_by',
                'bbm_pengambilan_struk_diterima',
                'bbm_pengambilan_status',
                'bbm_pengambilan_struk',
            ]);
            $table->string('bbm_pengambilan_tempat', 150)->nullable()->after('bbm_pengambilan_harga');
        });
    }
};
