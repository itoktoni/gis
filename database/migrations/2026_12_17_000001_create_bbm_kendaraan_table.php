<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bbm_kendaraan', function (Blueprint $table) {
            $table->bigIncrements('bbm_kendaraan_id');
            $table->string('bbm_kendaraan_plat', 30)->nullable();
            $table->unsignedBigInteger('bbm_kendaraan_user_id')->nullable();
            $table->foreign('bbm_kendaraan_user_id')->references('id')->on('users')->nullOnDelete();
            $table->string('bbm_kendaraan_nama', 150)->nullable();
            $table->string('bbm_kendaraan_status', 20)->nullable();
            $table->string('bbm_kendaraan_jenis', 20)->default('mobil');
            $table->string('bbm_kendaraan_type', 50)->nullable();
            $table->unsignedInteger('bbm_kendaraan_jatah')->default(100);
            $table->string('bbm_kendaraan_keterangan', 255)->nullable();
            $table->timestamps();

            // 1 user = 1 kendaraan. NULL boleh berulang di MySQL/SQLite.
            $table->unique('bbm_kendaraan_user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bbm_kendaraan');
    }
};
