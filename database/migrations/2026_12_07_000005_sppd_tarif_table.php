<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sppd_tarif', function (Blueprint $table) {
            $table->id('sppd_tarif_id');
            $table->unsignedBigInteger('sppd_tarif_id_user')->unique();
            $table->unsignedInteger('sppd_tarif_uang_harian')->default(0);
            $table->unsignedInteger('sppd_tarif_uang_makan')->default(0);
            $table->unsignedInteger('sppd_tarif_uang_penginapan')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sppd_tarif');
    }
};
