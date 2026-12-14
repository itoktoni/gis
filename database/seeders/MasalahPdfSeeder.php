<?php

namespace Database\Seeders;

use App\Models\Kebun;
use App\Models\Masalah;
use Illuminate\Database\Seeder;

class MasalahPdfSeeder extends Seeder
{
    public function run(): void
    {
        $ids = Kebun::pluck('kebun_id', 'kebun_nama');
        $kms = $ids['eks PT Karya Makmur Sejahtera ( KMS )'] ?? null;
        $akpl = $ids['eks PT Agrokarya Prima Lestari ( AKPL )'] ?? null;
        $sr = $ids['eks PT Sungai Rangit'] ?? null;

        $rows = [
            ['kebun' => $kms, 'tgl' => '2026-07-17', 'status' => 'proses',
                'permasalahan' => 'Tindak pidana Pencurian Dengan Pemberatan TBS (LP/B/175/VII/2026/SPKT/POLDA KALTENG)',
                'kondisi' => 'Distrik 4, Eks PT KMS, Luas BA 7.685,53 Ha. Lokasi: Blok K38C PT Agrinas Palma Nusantara Persero wilayah eks PT KMS, Tumbang Penyahuan, Bukit Santuai, Kab. Kotawaringin Timur.',
                'dampak' => 'Kerugian 4.650 MT TBS senilai Rp.17.076.768.500,- pada areal 775 Ha (3 bulan terakhir). Barang bukti: - (Blok K38C).',
                'penyebab' => 'Pasal 477 UU 1/2023 dan/atau Pasal 107 UU 39/2014 tentang Perkebunan. Pelaku: Sempung, Dkk.',
                'rtl' => 'Polda Kalteng. Penyidik: KA SPKT POLDA KALTENG KA SIAGA II U.B PS. PAYANMAS Hairun Majid Rifani, SH. Keterangan: portal ditutup terlapor, karyawan tak bisa bekerja, mediasi gagal, terlapor panen di areal PT APN.'],
            ['kebun' => $kms, 'tgl' => '2026-10-26', 'status' => 'proses',
                'permasalahan' => 'Tindak pidana Pencurian Biasa Dengan Pemberatan (LP/B/7/X/2026/SPKT/POLRES SUKAMARA/POLDA KALTENG)',
                'kondisi' => 'Distrik 4, Eks PT KMS.', 'dampak' => '-', 'penyebab' => 'Pelaku: -',
                'rtl' => 'Polda Kalteng. Keterangan: Proses.'],
            ['kebun' => $kms, 'tgl' => '2026-10-26', 'status' => 'proses',
                'permasalahan' => 'Tindak pidana Pencurian Biasa Dengan Pemberatan (LP/B/8/X/2026/SPKT/POLRES SUKAMARA/POLDA KALTENG)',
                'kondisi' => 'Distrik 4, Eks PT KMS.', 'dampak' => '-', 'penyebab' => 'Pelaku: -',
                'rtl' => 'Polda Kalteng. Keterangan: Proses.'],
            ['kebun' => $kms, 'tgl' => '2026-10-26', 'status' => 'proses',
                'permasalahan' => 'Tindak pidana Pencurian Biasa Dengan Pemberatan (LP/B/9/X/2026/SPKT/POLRES SUKAMARA/POLDA KALTENG)',
                'kondisi' => 'Distrik 4, Eks PT KMS.', 'dampak' => '-', 'penyebab' => 'Pelaku: -',
                'rtl' => 'Polda Kalteng. Keterangan: Proses.'],
            ['kebun' => $akpl, 'tgl' => '2026-11-11', 'status' => 'proses',
                'permasalahan' => 'Tindak Pidana Penggelapan Dana Hasil Penjualan TBS 1.202.043,15 Kilo yang menjadi Hak APN (Pelapor: Arief Prayogo - Kabag Keuangan)',
                'kondisi' => 'Distrik 4, Eks PT AKPL, Luas 3.351,80 Ha. Lokasi: Eks Kebun AKPL.',
                'dampak' => 'Barang bukti: TBS 1.202.043,15 Kilo.', 'penyebab' => 'Pasal 486 dan Pasal 486 UU Nomor 1 Tahun 2023 (KUHP). Pelaku: Catur M.',
                'rtl' => 'Polda Kalteng. Penyidik: Ferry.'],
            ['kebun' => $akpl, 'tgl' => '2026-11-11', 'status' => 'proses',
                'permasalahan' => 'Pemberitahuan Perkembangan Hasil Penyelidikan (R/92/XI/2026/SUBDIT I KAMNEG/DITKRESKRIMUM)',
                'kondisi' => 'Distrik 4, Eks PT AKPL, 3.351,80 Ha. Lokasi: Eks Kebun AKPL.',
                'dampak' => '-', 'penyebab' => 'Pasal 486 KUHP.',
                'rtl' => 'Polda Kalteng. Penyidik: AKP Gendut Prasetyo, S.H.'],
            ['kebun' => $akpl, 'tgl' => '2026-11-11', 'status' => 'proses',
                'permasalahan' => 'Permintaan Klarifikasi atas Laporan Arief Prayogo - Kabag Keuangan (R/92/XI/2026/SUBDIT I KAMNEG/DITKRESKRIMUM)',
                'kondisi' => 'Distrik 4, Eks PT AKPL, 3.351,80 Ha. Lokasi: Eks Kebun AKPL.',
                'dampak' => '-', 'penyebab' => 'Pasal 486 KUHP.',
                'rtl' => 'Polda Kalteng. Penyidik: AKP Gendut Prasetyo, S.H.'],
            ['kebun' => $akpl, 'tgl' => '2026-11-16', 'status' => 'proses',
                'permasalahan' => 'Dugaan Tindak Pidana Pencurian (Lap.Duan/40/XI/2026/KA SPKT)',
                'kondisi' => 'Distrik 4, Eks PT AKPL, 3.351,80 Ha. Lokasi: Eks Kebun AKPL.',
                'dampak' => '-', 'penyebab' => '-',
                'rtl' => 'Polres Sukamara. Keterangan: On Proses.'],
            ['kebun' => $sr, 'tgl' => '2026-11-11', 'status' => 'proses',
                'permasalahan' => 'Undangan Klarifikasi Atas Nama Bapak Sujono (Plh Manager Kebun Eks PT Sungai Rangit) (B/166/XI/RES.1.8./2026)',
                'kondisi' => 'Distrik 2, Eks PT Sungai Rangit, 6.030,03 Ha. Lokasi: Eks PT Sungai Rangit blok O07507 Divisi 4 Sukamara Estate Desa Kartamulia, Kec. Sukamara, Kab. Sukamara.',
                'dampak' => '-', 'penyebab' => 'Pasal 107 huruf D UU No. 39/2024, Pasal 476 dan Pasal 591 huruf a KUHP.',
                'rtl' => 'Polres Sukamara. Keterangan: Menolak Permohonan RJ Dari Para Tersangka Pencurian TBS.'],
            ['kebun' => $sr, 'tgl' => '2026-11-21', 'status' => 'proses',
                'permasalahan' => 'Undangan Mediasi Atas Nama Bapak Bachrul Ulum (B/528/XI/RES.1.8./2026/Reskrim)',
                'kondisi' => 'Distrik 2, Eks PT Sungai Rangit, 6.030,03 Ha. Lokasi: blok O07507 Divisi 4 Sukamara Estate Desa Kartamulia, Kec. Sukamara, Kab. Sukamara.',
                'dampak' => '-', 'penyebab' => 'Pasal 107 huruf D UU No. 39/2024 Jo. Pasal 20 huruf C UU Nomor 1 Tahun 2023 dan/atau Pasal 477 Ayat (1) huruf g UU Nomor 1 Tahun 2023.',
                'rtl' => 'Polres Sukamara. Penyidik: Ryan Eka Setiawan, S.Tr.K., S.I.K., M.M.'],
            ['kebun' => $kms, 'tgl' => '2026-12-01', 'status' => 'open',
                'permasalahan' => 'Dugaan Tindak Pidana Pengancaman (LP/B/310/XII/2026/SPKT/POLDA KALTENG)',
                'kondisi' => 'Distrik 4, Eks PT KMS, 7.685,53 Ha. Lokasi: Eks PT KMS Blok G46B, Desa Tumbang Panyahuan, Bukit Santuai, Kab. Kotawaringin Timur.',
                'dampak' => '-', 'penyebab' => 'Pasal 448 Ayat (1) UU Nomor 1 Tahun 2023. Pelaku: Rainus Semsuda Als Rais.',
                'rtl' => 'Polda Kalteng.'],
            ['kebun' => $akpl, 'tgl' => '2026-12-06', 'status' => 'proses',
                'permasalahan' => 'Dugaan Tindak Pidana Pencurian Buah Kelapa Sawit (Dumas 018/EM/9OPH/XII/2026)',
                'kondisi' => 'Distrik 4, Eks PT AKPL, 3.351,80 Ha. Lokasi: Eks Kebun AKPL Desa Tumbang Tilap, Kec. Bukit Santuai, Kab. Kotim, Kalteng.',
                'dampak' => '-', 'penyebab' => 'Pasal 479 Ayat (2) huruf d jo. Ayat (1) UU Nomor 1 Tahun 2023.',
                'rtl' => 'Polres Kotawaringin Timur. Keterangan: On Proses.'],
        ];

        foreach ($rows as $r) {
            if (! $r['kebun']) {
                continue;
            }
            Masalah::updateOrCreate(
                ['masalah_id_kebun' => $r['kebun'], 'masalah_permasalahan' => $r['permasalahan']],
                ['masalah_tanggal' => $r['tgl'], 'masalah_kondisi' => $r['kondisi'],
                    'masalah_dampak' => $r['dampak'], 'masalah_penyebab' => $r['penyebab'],
                    'masalah_rtl' => $r['rtl'], 'masalah_status' => $r['status']]
            );
        }
    }
}
