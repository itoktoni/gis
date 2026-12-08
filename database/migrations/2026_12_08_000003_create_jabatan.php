<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jabatan', function (Blueprint $table) {
            $table->id('jabatan_id');
            $table->string('jabatan_kode', 20)->unique();
            $table->string('jabatan_nama');
            $table->unsignedBigInteger('jabatan_id_parent')->nullable();
            $table->unsignedInteger('jabatan_id_divisi')->nullable();
            $table->unsignedInteger('jabatan_urutan')->default(0);
            $table->string('jabatan_keterangan')->nullable();
            $table->timestamps();

            $table->foreign('jabatan_id_parent', 'fk_jabatan_parent')
                ->references('jabatan_id')->on('jabatan')->nullOnDelete();
            $table->foreign('jabatan_id_divisi', 'fk_jabatan_divisi')
                ->references('divisi_id')->on('divisi')->nullOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id_jabatan')->nullable()->after('jabatan');
            $table->foreign('user_id_jabatan', 'fk_user_jabatan')
                ->references('jabatan_id')->on('jabatan')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign('fk_user_jabatan');
            $table->dropColumn('user_id_jabatan');
        });
        Schema::dropIfExists('jabatan');
    }
};
