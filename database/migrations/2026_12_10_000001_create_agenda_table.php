<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agenda', function (Blueprint $table) {
            $table->id('agenda_id');
            $table->string('agenda_judul');
            $table->text('agenda_deskripsi')->nullable();
            $table->string('agenda_hari', 20)->nullable();
            $table->date('agenda_tanggal')->nullable();
            $table->string('agenda_jam', 50)->nullable();
            $table->string('agenda_tempat')->nullable();
            $table->string('agenda_tag', 100)->nullable();
            $table->string('agenda_icon', 50)->default('event');
            $table->boolean('agenda_aktif')->default(true);
            $table->integer('agenda_urutan')->default(0);
            $table->timestamps();
        });

        DB::table('agenda')->insert([
            'agenda_judul' => 'Senam Bersama',
            'agenda_hari' => 'Jumat',
            'agenda_jam' => '06.15 WIB',
            'agenda_tempat' => 'Halaman Kantor',
            'agenda_tag' => 'Rutin mingguan',
            'agenda_icon' => 'fitness_center',
            'agenda_aktif' => true,
            'agenda_urutan' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('agenda');
    }
};
