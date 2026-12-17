<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bbm_pengambilan', function (Blueprint $table) {
            $table->bigIncrements('bbm_pengambilan_id');
            $table->unsignedBigInteger('bbm_pengambilan_kendaraan_id');
            $table->foreign('bbm_pengambilan_kendaraan_id')->references('bbm_kendaraan_id')->on('bbm_kendaraan')->cascadeOnDelete();
            $table->unsignedBigInteger('bbm_pengambilan_user_id')->nullable();
            $table->foreign('bbm_pengambilan_user_id')->references('id')->on('users')->nullOnDelete();
            $table->date('bbm_pengambilan_tanggal');
            $table->decimal('bbm_pengambilan_liter', 8, 2);
            $table->decimal('bbm_pengambilan_harga', 12, 2)->nullable();
            $table->string('bbm_pengambilan_tempat', 150)->nullable();
            $table->string('bbm_pengambilan_keterangan', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bbm_pengambilan');
    }
};
