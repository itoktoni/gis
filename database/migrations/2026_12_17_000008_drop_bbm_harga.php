<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Harga per liter tidak dipakai — pengambilan BBM hanya mencatat liter. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bbm_pengambilan', function (Blueprint $table) {
            $table->dropColumn('bbm_pengambilan_harga');
        });
    }

    public function down(): void
    {
        Schema::table('bbm_pengambilan', function (Blueprint $table) {
            $table->decimal('bbm_pengambilan_harga', 12, 2)->nullable()->after('bbm_pengambilan_liter');
        });
    }
};
