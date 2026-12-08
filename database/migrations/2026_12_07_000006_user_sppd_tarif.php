<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('user_uang_harian')->default(0)->after('jabatan');
            $table->unsignedInteger('user_uang_makan')->default(0)->after('user_uang_harian');
            $table->unsignedInteger('user_uang_penginapan')->default(0)->after('user_uang_makan');
        });

        Schema::dropIfExists('sppd_tarif');
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['user_uang_harian', 'user_uang_makan', 'user_uang_penginapan']);
        });
    }
};
