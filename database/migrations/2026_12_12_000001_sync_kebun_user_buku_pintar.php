<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Sinkronisasi kebun_user dengan kolom "Lokasi Kerja" pada
 * DATA PERSONIL Buku Pintar Reg IX (Kalteng 2) posisi 16 Nov 2026.
 *
 * Aturan:
 * - Lokasi "Regional Office ..." / "... (Penugasan Regional Office)"
 *   → lepas semua penugasan (kosong = tampil "Regional Office" di mobile).
 *   Berlaku untuk: Elfrida Manurung (#35), Hamdi (#18),
 *   Sarah Pardede (#54), Muhammad Taufiq (#40).
 * - Ka.Bag. Distrik yang belum punya penugasan → seluruh kebun distriknya:
 *   Said Nizam Luthfi → Distrik 3 (kolom D3 pada bagan org Distrik),
 *   Heri Purnomo → Distrik 1 (kolom D1 pada bagan org Distrik).
 * - Riansyah (Asisten Tanaman PT Agro Indomas & PT Rim Capital)
 *   → tambah kebun eks PT Rim Capital yang belum terpasang.
 *
 * Idempoten: aman dijalankan ulang.
 */
return new class extends Migration
{
    private const RO_IDS = [57, 47, 72, 61]; // Elfrida, Hamdi, Sarah, M. Taufiq

    public function up(): void
    {
        $now = now()->toDateTimeString();

        // 1. Penugasan Regional Office → kosongkan kebun_user.
        DB::table('kebun_user')->whereIn('user_id', self::RO_IDS)->delete();

        // 2. Said Nizam Luthfi (#102) → seluruh kebun Distrik 3.
        $this->attachDistrik(102, 3, $now);

        // 3. Heri Purnomo (#92) → seluruh kebun Distrik 1.
        $this->attachDistrik(92, 1, $now);

        // 4. Riansyah (#55) → tambah kebun eks PT Rim Capital (K72).
        if (! DB::table('kebun_user')->where('user_id', 55)->where('kebun_id', 72)->exists()) {
            DB::table('kebun_user')->insert([
                'user_id' => 55, 'kebun_id' => 72,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        $now = now()->toDateTimeString();

        // Kembalikan 4 orang RO ke seluruh kebun distriknya masing-masing.
        $this->attachDistrik(57, 4, $now); // Elfrida → Distrik 4
        $this->attachDistrik(47, 1, $now); // Hamdi → Distrik 1
        $this->attachDistrik(72, 1, $now); // Sarah → Distrik 1
        $this->attachDistrik(61, 4, $now); // M. Taufiq → Distrik 4

        // Lepas kembali tambahan dari up().
        DB::table('kebun_user')->whereIn('user_id', [102, 92])->delete();
        DB::table('kebun_user')->where('user_id', 55)->where('kebun_id', 72)->delete();
    }

    private function attachDistrik(int $userId, int $distrikId, string $now): void
    {
        $ids = DB::table('kebun')->where('kebun_id_distrik', $distrikId)->pluck('kebun_id');
        foreach ($ids as $kid) {
            if (! DB::table('kebun_user')->where('user_id', $userId)->where('kebun_id', $kid)->exists()) {
                DB::table('kebun_user')->insert([
                    'user_id' => $userId, 'kebun_id' => $kid,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }
};
