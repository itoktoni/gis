<?php

namespace Database\Seeders;

use App\Models\Kebun;
use App\Models\Masalah;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class KebunDetailTestSeeder extends Seeder
{
    public function run(): void
    {
        $kebuns = [
            ['kebun_nama' => 'TEST Kebun Sawit A', 'kebun_luas_ha' => 120.5, 'kebun_jumlah_pohon' => 16500, 'kebun_status' => 'aktif', 'kebun_target_produksi_kg' => 2500000, 'kebun_rkap_kg' => 2300000],
            ['kebun_nama' => 'TEST Kebun Sawit B', 'kebun_luas_ha' => 85.0, 'kebun_jumlah_pohon' => 11000, 'kebun_status' => 'aktif', 'kebun_target_produksi_kg' => 1800000, 'kebun_rkap_kg' => 1700000],
            ['kebun_nama' => 'TEST Kebun Sawit C', 'kebun_luas_ha' => 45.0, 'kebun_jumlah_pohon' => 6000, 'kebun_status' => 'replanting', 'kebun_target_produksi_kg' => 500000, 'kebun_rkap_kg' => 450000],
        ];

        $histories = [
            'TEST Kebun Sawit A' => [
                ['tgl' => '-180 hari', 'status' => 'selesai', 'masalah' => 'Perintisan awal lahan dan pembukaan jalan kebun', 'kondisi' => 'Lahan semak, belum ada akses', 'dampak' => 'Alat berat sulit masuk', 'penyebab' => 'Belum ada infrastruktur', 'rtl' => 'Sewa 2 unit excavator, buat jalan 3 km'],
                ['tgl' => '-120 hari', 'status' => 'selesai', 'masalah' => 'Pengadaan bibit unggul varietas DxP', 'kondisi' => 'Butuh 16.500 bibit', 'dampak' => 'Jadwal tanam mundur 2 minggu', 'penyebab' => 'Supplier telat kirim', 'rtl' => 'Ganti supplier, bibit datang bertahap'],
                ['tgl' => '-60 hari', 'status' => 'proses', 'masalah' => 'Serangan hama kumbang tanduk (Oryctes)', 'kondisi' => '15% pohon muda terserang', 'dampak' => 'Pertumbuhan terhambat', 'penyebab' => 'Sanitasi tajuk kurang', 'rtl' => 'Feromon trap 1 per 2 ha + sanitasi mingguan'],
                ['tgl' => '-10 hari', 'status' => 'open', 'masalah' => 'Klaim lahan warga di blok utara ±5 ha', 'kondisi' => 'Warga mematok dan melarang pekerja masuk', 'dampak' => 'Perawatan blok utara terhenti', 'penyebab' => 'Batas HGU belum dipasang patok permanen', 'rtl' => 'Mediasi dengan kades + pengukuran ulang BPN'],
                ['tgl' => '-2 hari', 'status' => 'open', 'masalah' => 'Jalan angkut rusak setelah hujan deras', 'kondisi' => 'Truk tidak bisa masuk blok C-D', 'dampak' => 'Panen tertunda 200 ton', 'penyebab' => 'Drainase tersumbat', 'rtl' => 'Perbaikan jalan + normalisasi parit'],
            ],
            'TEST Kebun Sawit B' => [
                ['tgl' => '-90 hari', 'status' => 'selesai', 'masalah' => 'Kekurangan tenaga panen saat peak season', 'kondisi' => 'Hanya 12 dari 20 pemanen tersedia', 'dampak' => 'Brondolan tidak terkutip, mutu turun', 'penyebab' => 'Upah kalah dengan kebun tetangga', 'rtl' => 'Penyesuaian premi panen + rekrut 8 orang'],
                ['tgl' => '-5 hari', 'status' => 'open', 'masalah' => 'Pencurian TBS di blok pinggir jalan', 'kondisi' => 'Kehilangan ±2 ton/minggu', 'dampak' => 'Susut produksi', 'penyebab' => 'Patroli malam kosong', 'rtl' => 'Tambah 2 security shift malam + portal blok'],
            ],
            'TEST Kebun Sawit C' => [
                ['tgl' => '-200 hari', 'status' => 'selesai', 'masalah' => 'Program replanting 45 ha dimulai', 'kondisi' => 'Pohon tua produktivitas < 8 ton/ha/tahun', 'dampak' => 'Produksi turun sementara', 'penyebab' => 'Umur tanaman > 28 tahun', 'rtl' => 'Chipping + penanaman ulang bertahap'],
                ['tgl' => '-30 hari', 'status' => 'proses', 'masalah' => 'Kekeringan bibit muda musim kemarau', 'kondisi' => 'Curah hujan < 60 mm/bulan', 'dampak' => '5% bibit stres air', 'penyebab' => 'Sumur bor hanya 1 unit', 'rtl' => 'Penyiraman manual + tambah 1 sumur bor'],
            ],
        ];

        foreach ($kebuns as $k) {
            $kebun = Kebun::updateOrCreate(['kebun_nama' => $k['kebun_nama']], $k);
            // Simulasi "berdiri dari awal": set created_at mundur 1 tahun
            $kebun->update(['created_at' => Carbon::now()->subYear(), 'updated_at' => now()]);

            foreach ($histories[$k['kebun_nama']] as $h) {
                Masalah::updateOrCreate(
                    ['masalah_id_kebun' => $kebun->kebun_id, 'masalah_permasalahan' => $h['masalah']],
                    [
                        'masalah_tanggal' => Carbon::parse($h['tgl'])->toDateString(),
                        'masalah_kondisi' => $h['kondisi'],
                        'masalah_dampak' => $h['dampak'],
                        'masalah_penyebab' => $h['penyebab'],
                        'masalah_rtl' => $h['rtl'],
                        'masalah_status' => $h['status'],
                    ]
                );
            }
        }
    }
}
