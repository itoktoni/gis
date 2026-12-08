<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sppd', function (Blueprint $table) {
            $table->text('sppd_keterangan')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('sppd', function (Blueprint $table) {
            $table->string('sppd_keterangan', 255)->nullable()->change();
        });
    }
};
