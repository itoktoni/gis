<?php

namespace Database\Seeders;

use App\Models\Distrik;
use App\Models\Kebun;
use App\Models\Pt;
use Illuminate\Database\Seeder;

class SyncPtDistrikSeeder extends Seeder
{
    /** [distrik_kode, nama] — keduanya disimpan sebagai "eks PT ...". */
    private array $map = [
        ['D01', 'eks PT Musirawas Citraharpindo'],
        ['D01', 'eks PT Sumur Pandan Wangi'],
        ['D01', 'eks PT Gunung Sejahtera Puti Pesona'],
        ['D01', 'eks PT Natai Sawit Perkasa'],
        ['D02', 'eks PT Kalimantan Sawit Kusuma'],
        ['D02', 'eks PT Sukses Karya Mandiri'],
        ['D02', 'eks PT Sungai Rangit'],
        ['D02', 'eks PT Usaha Agro Indonesia'],
        ['D02', 'eks PT Harapan Hibrida Kalbar'],
        ['D03', 'eks PT Putra Pandawa Lima'],
        ['D03', 'eks PT First Lamandau Timber International'],
        ['D03', 'eks PT Sawit Lamandau Raya'],
        ['D03', 'eks PT Sawit Mandiri Lestari (CBI)'],
        ['D04', 'eks PT Agrokarya Prima Lestari'],
        ['D04', 'eks PT Karya Makmur Sejahtera'],
        ['D04', 'eks PT Mitrakarya Agroindo'],
        ['D05', 'eks PT Agro Indomas (Kalteng)'],
        ['D05', 'eks PT Rim Capital'],
        ['D05', 'eks PT Rimba Harapan Sakti'],
        ['D05', 'eks PT Sarana Titian Permata'],
        ['D05', 'eks PT Mustika Sembuluh'],
    ];

    /** Normalisasi untuk pencocokan: buang prefix eks/ex, kurung, samakan pendawa/pandawa. */
    public static function normalize(string $s): string
    {
        $s = mb_strtolower(trim((string) $s));
        $s = preg_replace('/^(eks|ex\.?)\s+/u', '', $s);
        $s = trim(preg_replace('/\s*\(.*?\)\s*/', '', $s));

        return str_replace('pendawa', 'pandawa', $s);
    }

    public function run(): void
    {
        foreach (['D01' => 'Distrik 1', 'D02' => 'Distrik 2', 'D03' => 'Distrik 3', 'D04' => 'Distrik 4', 'D05' => 'Distrik 5'] as $kode => $nama) {
            Distrik::updateOrCreate(['distrik_kode' => $kode], ['distrik_nama' => $nama]);
        }

        // 2. Upsert 20 PT sebagai "eks PT ..." (cocokkan juga nama lama "PT ..." bila ada)
        $norm = [self::class, 'normalize'];
        $ptByNorm = [];
        $no = 1;
        foreach ($this->map as [$kode, $nama]) {
            $key = $norm($nama);
            $pt = Pt::get()->first(fn ($p) => $norm($p->pt_nama) === $key);
            if (! $pt) {
                $pt = Pt::create([
                    'pt_kode' => 'PT-'.$kode.'-'.str_pad($no, 2, '0', STR_PAD_LEFT),
                    'pt_nama' => $nama,
                    'pt_keterangan' => 'Distrik '.substr($kode, 1),
                ]);
            } else {
                $pt->update(['pt_nama' => $nama]);
            }
            $ptByNorm[$key] = $pt;
            $no++;
        }

        // 3. Rename kebun "PT ..." -> "eks PT ..." + tautkan PT + distrik
        $linked = 0;
        $renamed = 0;
        $distrikByKode = Distrik::pluck('distrik_id', 'distrik_kode');
        foreach ($this->map as [$kode, $nama]) {
            $key = $norm($nama);
            $pt = $ptByNorm[$key];
            $kebun = Kebun::get()->first(fn ($k) => $norm($k->kebun_nama) === $key);
            if ($kebun) {
                $attrs = ['kebun_id_pt' => $pt->pt_id, 'kebun_id_distrik' => $distrikByKode[$kode]];
                if ($kebun->kebun_nama !== $nama) {
                    $attrs['kebun_nama'] = $nama;
                    $renamed++;
                }
                $kebun->update($attrs);
                $linked++;
            }
        }

        $this->command->info("Sync selesai: 5 distrik, 20 PT (eks), {$linked} kebun tertaut, {$renamed} kebun di-rename.");
    }
}
