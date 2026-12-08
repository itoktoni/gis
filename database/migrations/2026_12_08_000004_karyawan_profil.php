<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nik', 20)->nullable()->unique()->after('email');
            $table->date('tanggal_lahir')->nullable()->after('nik');
            $table->date('tanggal_masuk')->nullable()->after('tanggal_lahir');
            $table->string('status_karyawan', 20)->default('tetap')->after('role');
            $table->date('kontrak_mulai')->nullable()->after('tanggal_masuk');
            $table->date('kontrak_selesai')->nullable()->after('kontrak_mulai');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['nik']);
            $table->dropColumn(['nik', 'tanggal_lahir', 'tanggal_masuk', 'status_karyawan', 'kontrak_mulai', 'kontrak_selesai']);
        });
    }
};
