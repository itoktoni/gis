<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Master kendaraan BBM (Reg IX / Kalteng 2) per 17 Des 2026.
 * Jatah: mobil 100 liter/bulan, motor 60 liter/bulan — melekat per kendaraan.
 * User dipetakan dari nama ke tabel users; nama yang tidak ada (Mobil Pool,
 * Made) disimpan apa adanya dengan user_id kosong. Idempoten.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now()->toDateTimeString();

        foreach ($this->rows() as $r) {
            [$plat, $nama, $status, $type, $candidates] = $r;
            $key = $plat !== '-'
                ? ['bbm_kendaraan_plat' => $plat]
                : ['bbm_kendaraan_nama' => $nama];

            if (DB::table('bbm_kendaraan')->where($key)->exists()) {
                continue;
            }

            DB::table('bbm_kendaraan')->insert(array_merge($key, [
                'bbm_kendaraan_user_id' => $this->findUser($candidates),
                'bbm_kendaraan_nama' => $nama,
                'bbm_kendaraan_status' => $status,
                'bbm_kendaraan_jenis' => 'mobil',
                'bbm_kendaraan_type' => $type ?: null,
                'bbm_kendaraan_jatah' => 100,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }
    }

    public function down(): void
    {
        DB::table('bbm_kendaraan')->delete();
    }

    /** [plat, nama di sumber, sewa/cop, type, kandidat nama di users] */
    private function rows(): array
    {
        return [
            ['KH 1966 YC', 'Darmansyah Siregar', 'Sewa', 'Fortuner', ['Darmansyah Siregar']],
            ['KH 1104 TT', 'Dhani Diansurya Hasibuan', 'Sewa', 'Pajero', ['Dhani Diansurya Hasibuan']],
            ['KH 1323 YC', 'Laksda TNI Purn. Bambang Sugiarto', 'Sewa', 'Pajero', ['Laksda TNI Purn. Bambang Sugiarto']],
            ['DA 1755 WB', 'Parlindungan Lubis', 'Sewa', 'Pajero', ['Parlindungan Lubis']],
            ['KH 8416 TD', 'Juatku Antono', 'Sewa', 'Hilux', ['Juatku Antono']],
            ['KH 8268 TD', 'Titon Tantular', 'Sewa', 'Hilux', ['Titon Tantular']],
            ['B 9515 TBC', 'Fakhrurrozy P. Lubis', 'Sewa', 'Hilux', ['Fakhrurrozy P. Lubis']],
            ['KH 8537 TD', 'Hamdi', 'Sewa', 'Hilux', ['Hamdi']],
            ['KH 8573 TD', 'Edi Kusnadi', 'Sewa', 'Hilux', ['Edi Kusnadi', 'Marsma TNI Purn. Edi Kusnadi']],
            ['KH 1025 TW', 'Mobil Pool 1', 'Sewa', 'Innova', []],
            ['KH 8649 FG', 'Sugiarto', 'Sewa', 'Hilux', ['Sugiarto']],
            ['DA 8287 CE', 'Made', 'Sewa', 'Triton', []],
            ['KT 8732 UB', 'Supriyanto', 'Sewa', 'Hilux', ['Supriyanto', 'Suprianto']],
            ['B 1693 VFK', 'Mobil Pool 2', 'Sewa', 'Innova', []],
            ['W 1280 SC', 'Mobil Pool 3', 'Sewa', 'Innova', []],
            ['B 9848 KBB', 'Erwin Romel Simanjuntak', 'COP', '', ['Erwin Romel Simanjuntak', 'Kolonel Purn. Erwin Romel Simanjuntak']],
            ['B 9825 KBB', 'Gatot Sawarna T.M', 'COP', '', ['Gatot Sawarna T.M', 'Kolonel Purn. Gatot Sarwana Trenggono Murni']],
            ['B 9104 UBF', 'Muh Jajar', 'COP', '', ['Muh Jajar', 'Kolonel Purn. Muh Jajar']],
            ['D 8302 FZ', 'Hindro Martono', 'COP', '', ['Hindro Martono', 'Brigjen TNI Purn. Hindro Martono']],
            ['D 8304 FZ', 'Aris Tri Priyanto', 'COP', '', ['Aris Tri Priyanto', 'Brigjen TNI Purn. Aris Tri Priyanto']],
            ['D 8612 TQ', 'Danni Koswara', 'COP', '', ['Danni Koswara', 'Brigjen TNI Purn. Danni Koswara']],
            ['B 9891 PBH', 'Sujono', 'COP', '', ['Sujono', 'Brigjen TNI Purn. Sujono']],
        ];
    }

    private function findUser(array $candidates): ?int
    {
        foreach ($candidates as $name) {
            $id = DB::table('users')->where('name', $name)->value('id');
            if ($id) {
                return (int) $id;
            }
        }

        // Fallback untuk nama yang ditulis tanpa gelar: cocokkan dua kata terakhir.
        if ($candidates !== []) {
            $words = preg_split('/\s+/', end($candidates));
            $tail = implode(' ', array_slice($words, -2));
            if (strlen($tail) >= 8) {
                $id = DB::table('users')->where('name', 'like', '%'.$tail.'%')->value('id');
                if ($id) {
                    return (int) $id;
                }
            }
        }

        return null;
    }
};
