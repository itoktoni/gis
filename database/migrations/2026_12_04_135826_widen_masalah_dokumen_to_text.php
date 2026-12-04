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
            $table->text('masalah_dokumen')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('masalah', function (Blueprint $table) {
            $table->string('masalah_dokumen', 255)->nullable()->change();
        });
    }
};
