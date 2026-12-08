<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(UserSeeder::class);
        $this->call(PtSeeder::class);
        $this->call(DistrikSeeder::class);
        $this->call(DivisiSeeder::class);
        $this->call(JabatanBukuPintarSeeder::class);
        $this->call(MasterRegIxSeeder::class);
        $this->call(VoucherStatusSeeder::class);
        $this->call(MasalahSeeder::class);
        $this->call(MasalahKlaimSeeder::class);
        $this->call(MasalahRawanSeeder::class);
        $this->call(VoucherSeeder::class);
        $this->call(ObjekSeeder::class);
        $this->call(MenuSeeder::class);

        // CATATAN: KebunSeeder, LhpSeeder, DummyPusinganSeeder sengaja TIDAK
        // dipanggil di sini — ketiganya hanya berisi data demo (Blok A–E,
        // Kebun A–F, LHP dummy) dan sudah dibersihkan dari database.
        // Jalankan manual per class bila butuh data demo di development:
        //   php artisan db:seed --class=KebunSeeder
    }
}
