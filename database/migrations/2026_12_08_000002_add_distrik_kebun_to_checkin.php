<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('checkin', function (Blueprint $table) {
            $table->unsignedBigInteger('checkin_id_distrik')->nullable()->after('kunjungan_id');
            $table->unsignedBigInteger('checkin_id_kebun')->nullable()->after('checkin_id_distrik');
        });
    }

    public function down(): void
    {
        Schema::table('checkin', function (Blueprint $table) {
            $table->dropColumn(['checkin_id_distrik', 'checkin_id_kebun']);
        });
    }
};
