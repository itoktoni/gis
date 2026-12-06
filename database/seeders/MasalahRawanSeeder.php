<?php

namespace Database\Seeders;

use App\Models\Kebun;
use App\Models\Masalah;
use Illuminate\Database\Seeder;

/**
 * Urutan tingkat kerawanan per Distrik (laporan awal Bpk RH HK).
 *
 * Satu baris per poin, terpetakan ke kebun terkait. Tanggal diisi saat
 * seeder dijalankan supaya selalu tampil paling atas (default urut
 * tanggal menurun). Status "open" karena semuanya klaim/konflik aktif.
 *
 * Idempoten: kunci unik = (kebun, judul), aman dijalankan berulang.
 */
class MasalahRawanSeeder extends Seeder
{
    public function run(): void
    {
        $tanggal = now()->toDateString();
        $kebunIds = Kebun::pluck('kebun_id', 'kebun_nama');
        $dibuat = 0;
        $diperbarui = 0;
        $dilewati = [];

        foreach ($this->rows() as $row) {
            $kebunId = $kebunIds[$row['kebun']] ?? null;
            if (! $kebunId) {
                $dilewati[] = $row['kebun'];

                continue;
            }

            $masalah = Masalah::firstOrNew([
                'masalah_id_kebun' => $kebunId,
                'masalah_permasalahan' => $row['judul'],
            ]);
            $masalah->masalah_tanggal = $tanggal;
            $masalah->masalah_kondisi = $row['isi']."\n\nSumber: Laporan awal urutan tingkat kerawanan per Distrik (Bpk RH HK).";
            $masalah->masalah_status = 'open';
            $masalah->created_by = null;
            $masalah->save();

            $masalah->wasRecentlyCreated ? $dibuat++ : $diperbarui++;
        }

        $this->command?->info("Masalah kerawanan: {$dibuat} dibuat, {$diperbarui} diperbarui.");
        if ($dilewati) {
            $this->command?->warn('Kebun tidak ditemukan: '.implode(', ', array_unique($dilewati)));
        }
    }

    /** @return array<int, array{kebun: string, judul: string, isi: string}> */
    private function rows(): array
    {
        return [
            [
                'kebun' => 'eks PT Karya Makmur Sejahtera',
                'judul' => '[Rawan D4-1] Eks PT KMS: diklaim masyarakat 1398,20 Ha, penjarahan, garong',
                'isi' => 'Urutan kerawanan 1 Distrik 4. Eks PT KMS: diklaim masyarakat 1398,20 Ha, penjarahan, garong.',
            ],
            [
                'kebun' => 'eks PT Agrokarya Prima Lestari',
                'judul' => '[Rawan D4-2] Eks PT AKPL: diklaim masyarakat 2392,51 Ha, penjarahan, garong',
                'isi' => 'Urutan kerawanan 2 Distrik 4. Eks PT AKPL: diklaim masyarakat 2392,51 Ha, penjarahan, garong.',
            ],
            [
                'kebun' => 'eks PT Telaga Sari Persada',
                'judul' => '[Rawan D4-3] Eks PT TSP (+-315,47 Ha): ada penolakan dari masyarakat',
                'isi' => 'Urutan kerawanan 3 Distrik 4. Eks PT TSP (+-315,47 Ha): ada penolakan dari masyarakat.',
            ],
            [
                'kebun' => 'eks PT Ciptatani Kumai Sejahtera',
                'judul' => '[Rawan D4-4] Eks PT CKS (+-941,98 Ha dikuasai kelompok masyarakat)',
                'isi' => 'Urutan kerawanan 4 Distrik 4. Eks PT CKS (+-941,98 Ha dikuasai kelompok masyarakat).',
            ],
            [
                'kebun' => 'eks PT Bina Sawit Abadi Pratama 1',
                'judul' => '[Rawan D4-5] PT BSAP (36,78 Ha tidak dapat dikuasai karena warga minta plasma 20%)',
                'isi' => 'Urutan kerawanan 5 Distrik 4. PT BSAP (36,78 Ha tidak dapat dikuasai karena warga minta plasma 20%).',
            ],
            [
                'kebun' => 'eks PT Tapian Nadenggan',
                'judul' => '[Rawan D4-6] Eks PT Tapian Nadenggan (64,91 Ha diklaim masyarakat, tanaman +-30 tahun)',
                'isi' => 'Urutan kerawanan 6 Distrik 4. Eks PT Tapian Nadenggan (64,91 Ha diklaim masyarakat dan usia tanaman sudah tua sekitar 30 tahun).',
            ],
            [
                'kebun' => 'eks PT Musirawas Citraharpindo',
                'judul' => '[Rawan D1-1] Eks PT MCH: klaimer (+-900 Ha diklaim masyarakat Desa Bangkal), penjarahan, garong',
                'isi' => 'Urutan kerawanan 1 Distrik 1. Eks PT MCH: klaimer (+-900 Ha diklaim masyarakat Desa Bangkal), penjarahan, garong.',
            ],
            [
                'kebun' => 'eks PT Sumur Pandan Wangi',
                'judul' => '[Rawan D1-2] Eks PT SPW: klaimer masyarakat Desa Paring Raya (+-180 Ha diklaim)',
                'isi' => 'Urutan kerawanan 2 Distrik 1. Eks PT SPW: klaimer oleh masyarakat Desa Paring Raya (+-180 Ha diklaim).',
            ],
            [
                'kebun' => 'eks PT Sungai Rangit',
                'judul' => '[Rawan D2-1] Eks PT Sungai Rangit (+-617 Ha diklaim PT SR alasan HGU, +-60,5 Ha diklaim 9 orang Desa Kartamulia)',
                'isi' => 'Urutan kerawanan 1 Distrik 2. Eks PT Sungai Rangit (+-617 Ha diklaim oleh PT SR alasan sedang proses HGU, dan sekitar 60,5 Ha diklaim oleh 9 orang Desa Kartamulia).',
            ],
            [
                'kebun' => 'eks PT Mustika Sembuluh',
                'judul' => '[Rawan D5-1] Eks PT Mustika Sembuluh (+-134 Ha diklaim masyarakat Desa Pondok Damar)',
                'isi' => 'Urutan kerawanan 1 Distrik 5. Eks PT Mustika Sembuluh (+-134 Ha diklaim oleh masyarakat Desa Pondok Damar).',
            ],
            [
                'kebun' => 'eks PT Nirmala Agro Lestari',
                'judul' => '[Rawan D3-1] Eks PT NAL (+-15 Ha diklaim oleh H Rere)',
                'isi' => 'Urutan kerawanan 1 Distrik 3. Eks PT NAL (+-15 Ha diklaim oleh H Rere).',
            ],
        ];
    }
}
