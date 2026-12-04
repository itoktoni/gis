<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('masalah', function (Blueprint $table) {
            // Tautan dokumen pendukung (mis. Google Drive), satu baris satu link (JSON array)
            $table->text('masalah_link')->nullable()->after('masalah_dokumen');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('masalah', function (Blueprint $table) {
            $table->dropColumn('masalah_link');
        });
    }
};
