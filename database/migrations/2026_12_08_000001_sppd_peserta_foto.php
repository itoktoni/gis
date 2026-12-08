<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sppd_peserta', function (Blueprint $table) {
            $table->json('sppd_peserta_foto')->nullable()->after('sppd_peserta_action_plan');
        });
    }

    public function down(): void
    {
        Schema::table('sppd_peserta', function (Blueprint $table) {
            $table->dropColumn('sppd_peserta_foto');
        });
    }
};
