<?php

namespace Database\Seeders;

use App\Models\Kebun;
use App\Models\Masalah;
use Illuminate\Database\Seeder;

/**
 * Impor "Permasalahan Tercatat" dari Rekap Data Klaim Regional IX (Kalteng 2).
 *
 * Sumber: docs/REKAP DATA KLAIM.pdf — 88 objek kebun, dipecah per poin bullet.
 * Tanggal data: Data Klaim Versi 4 (11 November 2026), dicatat di kolom kondisi.
 *
 * masalah_tanggal diisi tanggal saat seeder dijalankan supaya data terbaru
 * selalu tampil paling atas (default urut tanggal menurun).
 *
 * Idempoten: kunci unik = (kebun, judul), aman dijalankan berulang.
 */
class MasalahKlaimSeeder extends Seeder
{
    private const TANGGAL_DATA = '11 November 2026';

    public function run(): void
    {
        $tanggal = now()->toDateString();
        $kebunIds = $this->kebunLookup();
        $dibuat = 0;
        $diperbarui = 0;
        $dilewati = [];

        foreach ($this->groups() as $group) {
            $kebunId = $kebunIds[$this->key($group['kebun'])] ?? null;
            if (! $kebunId) {
                $dilewati[] = $group['kebun'];

                continue;
            }

            foreach ($group['items'] as $item) {
                $kondisi = $item['isi']."\n\nTanggal data: ".self::TANGGAL_DATA;
                if ($group['sumber'] !== '') {
                    $kondisi .= "\n\nSumber: {$group['sumber']}";
                }

                $masalah = Masalah::firstOrNew([
                    'masalah_id_kebun' => $kebunId,
                    'masalah_permasalahan' => $item['judul'],
                ]);
                $masalah->masalah_tanggal = $tanggal;
                $masalah->masalah_kondisi = $kondisi;
                $masalah->masalah_status = $item['status'];
                $masalah->created_by = null;
                $masalah->save();

                $masalah->wasRecentlyCreated ? $dibuat++ : $diperbarui++;
            }
        }

        $this->command?->info("Masalah klaim: {$dibuat} dibuat, {$diperbarui} diperbarui.");
        if ($dilewati) {
            $this->command?->warn('Kebun tidak ditemukan: '.implode(', ', array_unique($dilewati)));
        }
    }

    /** Peta kebun_id berdasarkan nama ternormalisasi + tahap (Thp 7 dipisah). */
    private function kebunLookup(): array
    {
        $out = [];
        foreach (Kebun::get(['kebun_id', 'kebun_nama']) as $kebun) {
            $out[$this->key($kebun->kebun_nama)] = $kebun->kebun_id;
        }

        return $out;
    }

    private function key(string $nama): string
    {
        $tahap = preg_match('/\b(?:thp|tahap)\s*7\b/i', $nama) ? '7' : '3';
        $nama = mb_strtolower(trim($nama));
        $nama = preg_replace('/^(eks|ex\.?)\s+/u', '', $nama);
        $nama = trim(preg_replace('/\s*\(.*?\)\s*/', '', $nama));
        $nama = str_replace('pendawa', 'pandawa', $nama);

        return $nama.'|'.$tahap;
    }

    /** @return array<int, array{kebun: string, sumber: string, items: array<int, array{judul: string, isi: string, status: string}>}> */
    private function groups(): array
    {
        return [
            [
                'kebun' => 'eks PT Musirawas Citraharpindo',
                'sumber' => 'Luas BA: Buku Pintar halaman 49. Luas kemitraan: Buku Pintar halaman 46. Luas klaim: Bahan Rapat Dewan Komisaris (4 November 2026), slide 15. Buku Pintar halaman 55 (posisi 7 Juli 2026) mencatat 848,28 Ha. Permasalahan: Buku Pintar halaman 49, 55, 67; Memorandum Divisi Proteksi, lampiran halaman 9; Rekap 66 Objek; Bahan Rapat Dewan Komisaris, slide 17; Arsip Hubungan Kelembagaan.',
                'items' => [
                    [
                        'judul' => 'Status pengelolaan: Kerja Sama Operasional dengan PT Berlian Bintara Beton',
                        'isi' => 'Status: Kerja Sama Operasional dengan PT Berlian Bintara Beton.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Klaim 5 kelompok masyarakat atas lahan inti 673,00 Ha dan lahan masyarakat 175,28 Ha (kelompok Concong dan keluarga melalui organisasi kemasyarakatan Tarik Borneo Bangkule Rajang; Edi Santoso dan Inggu; Ungkisma dan keluarga; Kelompok Masyarakat…',
                        'isi' => 'Klaim 5 kelompok masyarakat atas lahan inti 673,00 Ha dan lahan masyarakat 175,28 Ha (kelompok Concong dan keluarga melalui organisasi kemasyarakatan Tarik Borneo Bangkule Rajang; Edi Santoso dan Inggu; Ungkisma dan keluarga; Kelompok Masyarakat Bangkal (Junaidi/Binting); Anti P).',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Klaim hak ulayat melalui Dewan Pimpinan Daerah Tarik Borneo Bangkule Rajang; belum ada penyelesaian hukum',
                        'isi' => 'Klaim hak ulayat melalui Dewan Pimpinan Daerah Tarik Borneo Bangkule Rajang; belum ada penyelesaian hukum.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Data lapangan Distrik 1 (Memorandum Nomor 014/DM-1): 8 kelompok klaim per blok, dengan total klaim PT Musirawas Citraharpindo dan PT Sumur Pandan Wangi 1.097,59 Ha (PT Musirawas Citraharpindo 917,59 Ha)',
                        'isi' => 'Data lapangan Distrik 1 (Memorandum Nomor 014/DM-1): 8 kelompok klaim per blok, dengan total klaim PT Musirawas Citraharpindo dan PT Sumur Pandan Wangi 1.097,59 Ha (PT Musirawas Citraharpindo 917,59 Ha).',
                        'status' => 'open',
                    ],
                    [
                        'judul' => '5 laporan polisi/pengaduan (2 sudah ditindaklanjuti, 3 belum); kerugian tercatat Rp25.106.856',
                        'isi' => '5 laporan polisi/pengaduan (2 sudah ditindaklanjuti, 3 belum); kerugian tercatat Rp25.106.856.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Laporan Polisi Nomor LP/B/285/XI/2026 di Kepolisian Daerah Kalimantan Tengah (pencurian) diselesaikan melalui keadilan restoratif',
                        'isi' => 'Laporan Polisi Nomor LP/B/285/XI/2026 di Kepolisian Daerah Kalimantan Tengah (pencurian) diselesaikan melalui keadilan restoratif.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Termasuk objek prioritas pertama penanganan klaim dan pencurian',
                        'isi' => 'Termasuk objek prioritas pertama penanganan klaim dan pencurian.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 673,00 Ha, lahan masyarakat 175,28 Ha; kategori diklaim masyarakat',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 673,00 Ha, lahan masyarakat 175,28 Ha; kategori diklaim masyarakat.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Sumur Pandan Wangi',
                'sumber' => 'Luas BA: Buku Pintar halaman 49. Luas kemitraan: Buku Pintar halaman 46. Luas klaim: Bahan Rapat Dewan Komisaris (4 November 2026), slide 15. Angka sama dengan Buku Pintar halaman 55 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 49, 55, 67; Memorandum Divisi Proteksi, lampiran halaman 9; Data Klaim Versi 4; Rekap 66 Objek.',
                'items' => [
                    [
                        'judul' => 'Status pengelolaan: Kerja Sama Operasional dengan PT Berlian Bintara Beton',
                        'isi' => 'Status: Kerja Sama Operasional dengan PT Berlian Bintara Beton.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Klaim lahan inti 180,00 Ha oleh masyarakat Desa Paring Raya (Hendra/Ehen) disertai tuntutan plasma 20%; belum ada kesepakatan',
                        'isi' => 'Klaim lahan inti 180,00 Ha oleh masyarakat Desa Paring Raya (Hendra/Ehen) disertai tuntutan plasma 20%; belum ada kesepakatan.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Angka klaim gabungan dengan PT Musirawas Citraharpindo berbeda: 1.133,85 Ha (bahan rapat Dewan Komisaris) dan 1.097,59 Ha (data lapangan Distrik 1); perlu konfirmasi',
                        'isi' => 'Angka klaim gabungan dengan PT Musirawas Citraharpindo berbeda: 1.133,85 Ha (bahan rapat Dewan Komisaris) dan 1.097,59 Ha (data lapangan Distrik 1); perlu konfirmasi.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Termasuk objek prioritas kedua penanganan klaim dan pencurian',
                        'isi' => 'Termasuk objek prioritas kedua penanganan klaim dan pencurian.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 180,00 Ha; kategori diklaim masyarakat',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 180,00 Ha; kategori diklaim masyarakat.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Gunung Sejahtera Puti Pesona',
                'sumber' => 'Luas BA: Buku Pintar halaman 49. Luas kemitraan: Buku Pintar halaman 46. Luas klaim: Buku Pintar halaman 56 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 49, 56; Bahan Rapat Dewan Komisaris, slide 17.',
                'items' => [
                    [
                        'judul' => 'Status pengelolaan: pengelolaan mandiri oleh CV Talawang Nusantara',
                        'isi' => 'Status: pengelolaan mandiri oleh CV Talawang Nusantara.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Pada data klaim/okupasi posisi 7 Juli 2026, seluruh lahan inti 12,72 Ha tercatat dengan kategori belum cukup informasi (saat itu dalam proses pengajuan kerja sama melalui koperasi setempat)',
                        'isi' => 'Pada data klaim/okupasi posisi 7 Juli 2026, seluruh lahan inti 12,72 Ha tercatat dengan kategori belum cukup informasi (saat itu dalam proses pengajuan kerja sama melalui koperasi setempat).',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Disebut pada judul kelompok klaim bersama PT Musirawas Citraharpindo dan PT Sumur Pandan Wangi, tetapi tanpa angka klaim tersendiri',
                        'isi' => 'Disebut pada judul kelompok klaim bersama PT Musirawas Citraharpindo dan PT Sumur Pandan Wangi, tetapi tanpa angka klaim tersendiri.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 12,72 Ha; kategori belum cukup informasi',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 12,72 Ha; kategori belum cukup informasi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Natai Sawit Perkasa',
                'sumber' => 'Luas BA: Buku Pintar halaman 49. Luas kemitraan: Buku Pintar halaman 46. Luas klaim: Buku Pintar halaman 56 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 46, 49, 56.',
                'items' => [
                    [
                        'judul' => 'Status pengelolaan: pengelolaan mandiri oleh Koperasi Natai Tengkawang Sejahtera; luas yang dikelola 879,79 Ha berdasarkan laporan dari koperasi',
                        'isi' => 'Status: pengelolaan mandiri oleh Koperasi Natai Tengkawang Sejahtera; luas yang dikelola 879,79 Ha berdasarkan laporan dari koperasi.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Tidak ada lagi PT Natai Sawit Perkasa di lokasi; lahan inti 890,01 Ha diakui dan dikelola Koperasi Natai Tengkawang Sejahtera (kategori digarap/dikuasai masyarakat, posisi 7 Juli 2026)',
                        'isi' => 'Tidak ada lagi PT Natai Sawit Perkasa di lokasi; lahan inti 890,01 Ha diakui dan dikelola Koperasi Natai Tengkawang Sejahtera (kategori digarap/dikuasai masyarakat, posisi 7 Juli 2026).',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 890,01 Ha; kategori digarap/dikuasai masyarakat',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 890,01 Ha; kategori digarap/dikuasai masyarakat.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Surya Sawit Sejati',
                'sumber' => 'Luas BA: Buku Pintar halaman 49. Luas kemitraan: Buku Pintar halaman 46. Luas klaim: Buku Pintar halaman 56 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 47, 56; Memorandum Divisi Proteksi, lampiran halaman 10; Arsip Hubungan Kelembagaan; Rekap 66 Objek.',
                'items' => [
                    [
                        'judul' => 'Status pengelolaan: pengelolaan mandiri oleh PT Arta Wijaya Sagatama, tetapi belum beroperasi dan belum berproduksi karena pemilik lama (PT Surya Sawit Sejati) menolak penguasaan dan pengelolaan oleh Perusahaan',
                        'isi' => 'Status: pengelolaan mandiri oleh PT Arta Wijaya Sagatama, tetapi belum beroperasi dan belum berproduksi karena pemilik lama (PT Surya Sawit Sejati) menolak penguasaan dan pengelolaan oleh Perusahaan.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Lahan masih digarap pemilik lama: inti 479,88 Ha dan lahan masyarakat 196,83 Ha; pemilik lama mengajukan banding atas luasan yang disita Satuan Tugas Penertiban Kawasan Hutan',
                        'isi' => 'Lahan masih digarap pemilik lama: inti 479,88 Ha dan lahan masyarakat 196,83 Ha; pemilik lama mengajukan banding atas luasan yang disita Satuan Tugas Penertiban Kawasan Hutan.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'PT Surya Sawit Sejati menolak pemetaan menggunakan drone (surat Nomor 214/L-PB/VIII/2026)',
                        'isi' => 'PT Surya Sawit Sejati menolak pemetaan menggunakan drone (surat Nomor 214/L-PB/VIII/2026).',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Termasuk objek prioritas kedua penanganan klaim dan pencurian',
                        'isi' => 'Termasuk objek prioritas kedua penanganan klaim dan pencurian.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 479,88 Ha, lahan masyarakat 196,83 Ha; kategori digarap perusahaan lama',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 479,88 Ha, lahan masyarakat 196,83 Ha; kategori digarap perusahaan lama.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks Poktan Sungai Kakap Lestari',
                'sumber' => 'Luas BA: Buku Pintar halaman 49. Luas klaim: Buku Pintar halaman 55 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 49, 55; Memorandum Divisi Proteksi, lampiran halaman 8.',
                'items' => [
                    [
                        'judul' => 'Status pengelolaan: dalam proses pengelolaan mandiri oleh Kelompok Tani Sungai Kakap Lestari',
                        'isi' => 'Status: dalam proses pengelolaan mandiri oleh Kelompok Tani Sungai Kakap Lestari.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Areal tanam 476,24 Ha merupakan lahan kelompok masyarakat yang dikelola Koperasi Mendawai Tani; terdapat permasalahan legalitas',
                        'isi' => 'Areal tanam 476,24 Ha merupakan lahan kelompok masyarakat yang dikelola Koperasi Mendawai Tani; terdapat permasalahan legalitas.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 476,24 Ha; kategori digarap/dikuasai masyarakat',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 476,24 Ha; kategori digarap/dikuasai masyarakat.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Arut Sawit Mandiri',
                'sumber' => 'Luas BA: Buku Pintar halaman 49. Luas klaim: Buku Pintar halaman 57 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 49; Memorandum Divisi Proteksi, lampiran halaman 24.',
                'items' => [
                    [
                        'judul' => 'Mitra (PT Surga Graha Nusantara) mengundurkan diri; lahan belum dikelola dan sedang dalam proses agar dapat dikelola',
                        'isi' => 'Mitra (PT Surga Graha Nusantara) mengundurkan diri; lahan belum dikelola dan sedang dalam proses agar dapat dikelola.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Areal tanam 10,48 Ha dalam berita acara adalah lahan masyarakat yang diolah kelompok tani dan perorangan; ada penolakan masyarakat',
                        'isi' => 'Areal tanam 10,48 Ha dalam berita acara adalah lahan masyarakat yang diolah kelompok tani dan perorangan; ada penolakan masyarakat.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 10,48 Ha; kategori belum cukup informasi',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 10,48 Ha; kategori belum cukup informasi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Menthobi Sawit Jaya',
                'sumber' => 'Luas BA: Buku Pintar halaman 49. Luas klaim: Buku Pintar halaman 57 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 49; Memorandum Divisi Proteksi, lampiran halaman 15.',
                'items' => [
                    [
                        'judul' => 'Mitra (PT Surga Graha Nusantara) mengundurkan diri; lahan belum dikelola dan sedang dalam proses agar dapat dikelola',
                        'isi' => 'Mitra (PT Surga Graha Nusantara) mengundurkan diri; lahan belum dikelola dan sedang dalam proses agar dapat dikelola.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Areal tanam lahan inti hanya 7,24 Ha',
                        'isi' => 'Areal tanam lahan inti hanya 7,24 Ha.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 7,24 Ha; kategori belum cukup informasi',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 7,24 Ha; kategori belum cukup informasi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Gunung Sejahtera Ibu Pertiwi',
                'sumber' => 'Luas BA: Buku Pintar halaman 49. Luas klaim: Buku Pintar halaman 56 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 35–38, 49, 56.',
                'items' => [
                    [
                        'judul' => 'Mitra (PT Surga Graha Nusantara) mengundurkan diri; lahan belum dikelola dan sedang dalam proses agar dapat dikelola',
                        'isi' => 'Mitra (PT Surga Graha Nusantara) mengundurkan diri; lahan belum dikelola dan sedang dalam proses agar dapat dikelola.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Lahan 215,94 Ha dikuasai kelompok masyarakat dan 2,92 Ha lahan inti; posisi 7 Juli 2026 dalam proses pengajuan kerja sama melalui koperasi setempat',
                        'isi' => 'Lahan 215,94 Ha dikuasai kelompok masyarakat dan 2,92 Ha lahan inti; posisi 7 Juli 2026 dalam proses pengajuan kerja sama melalui koperasi setempat.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 2,92 Ha, lahan masyarakat 215,94 Ha; kategori belum cukup informasi',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 2,92 Ha, lahan masyarakat 215,94 Ha; kategori belum cukup informasi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Surya Indah Nusantara Pagi',
                'sumber' => 'Luas BA: Buku Pintar halaman 49. Luas klaim: Buku Pintar halaman 56 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 49, 56; Memorandum Divisi Proteksi, lampiran halaman 10.',
                'items' => [
                    [
                        'judul' => 'Mitra (PT Surga Graha Nusantara) mengundurkan diri; lahan belum dikelola dan sedang dalam proses agar dapat dikelola',
                        'isi' => 'Mitra (PT Surga Graha Nusantara) mengundurkan diri; lahan belum dikelola dan sedang dalam proses agar dapat dikelola.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Lahan kelompok masyarakat 2,74 Ha; areal tanam lahan inti hanya 0,49 Ha; terdapat permasalahan legalitas',
                        'isi' => 'Lahan kelompok masyarakat 2,74 Ha; areal tanam lahan inti hanya 0,49 Ha; terdapat permasalahan legalitas.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 0,49 Ha, lahan masyarakat 2,74 Ha; kategori belum cukup informasi',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 0,49 Ha, lahan masyarakat 2,74 Ha; kategori belum cukup informasi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks Koperasi Bedaun Maju Bersama',
                'sumber' => 'Luas BA: Buku Pintar halaman 49. Luas klaim: Buku Pintar halaman 57 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 49, 57; Memorandum Divisi Proteksi, lampiran halaman 12.',
                'items' => [
                    [
                        'judul' => 'Belum dikelola karena lahan sudah bersertifikat hak milik; seluruhnya 10,84 Ha kebun masyarakat',
                        'isi' => 'Belum dikelola karena lahan sudah bersertifikat hak milik; seluruhnya 10,84 Ha kebun masyarakat.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 10,84 Ha; kategori belum cukup informasi',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 10,84 Ha; kategori belum cukup informasi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Agro Menara Rachmat',
                'sumber' => 'Luas BA: Buku Pintar halaman 49. Luas klaim: Buku Pintar halaman 56 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 49, 56.',
                'items' => [
                    [
                        'judul' => 'Belum dikelola; sedang dalam proses agar dapat dikelola',
                        'isi' => 'Belum dikelola; sedang dalam proses agar dapat dikelola.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Lahan 32,13 Ha merupakan lahan masyarakat; posisi 7 Juli 2026 dalam proses pengajuan kerja sama melalui koperasi setempat',
                        'isi' => 'Lahan 32,13 Ha merupakan lahan masyarakat; posisi 7 Juli 2026 dalam proses pengajuan kerja sama melalui koperasi setempat.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 32,13 Ha; kategori belum cukup informasi',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 32,13 Ha; kategori belum cukup informasi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Citra Borneo Indah',
                'sumber' => 'Luas BA: Buku Pintar halaman 49. Luas klaim: Buku Pintar halaman 56 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 49, 56; Memorandum Divisi Proteksi, lampiran halaman 10; Data Klaim Versi 4.',
                'items' => [
                    [
                        'judul' => 'Tidak dapat dikerjasamakan karena lahan berupa rawa dan hutan campuran',
                        'isi' => 'Tidak dapat dikerjasamakan karena lahan berupa rawa dan hutan campuran.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Pada data klaim posisi 7 Juli 2026, seluruh 2.615,88 Ha tercatat sebagai kebun masyarakat; keterangan ini berbeda dengan kondisi rawa dan hutan campuran',
                        'isi' => 'Pada data klaim posisi 7 Juli 2026, seluruh 2.615,88 Ha tercatat sebagai kebun masyarakat; keterangan ini berbeda dengan kondisi rawa dan hutan campuran.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 2.615,88 Ha; kategori belum cukup informasi',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 2.615,88 Ha; kategori belum cukup informasi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Kalimantan Sawit Abadi',
                'sumber' => 'Luas BA: Buku Pintar halaman 49. Permasalahan: Buku Pintar halaman 49; Memorandum Divisi Proteksi, lampiran halaman 10.',
                'items' => [
                    [
                        'judul' => 'Tidak dapat dikerjasamakan; lahan 8,47 Ha berupa rawa dan hutan campuran tanpa areal tanam',
                        'isi' => 'Tidak dapat dikerjasamakan; lahan 8,47 Ha berupa rawa dan hutan campuran tanpa areal tanam.',
                        'status' => 'selesai',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Mitra Mendawai Sejati',
                'sumber' => 'Luas BA: Buku Pintar halaman 49. Permasalahan: Buku Pintar halaman 49; Memorandum Divisi Proteksi, lampiran halaman 10.',
                'items' => [
                    [
                        'judul' => 'Belum dikelola; sedang dalam proses agar dapat dikelola',
                        'isi' => 'Belum dikelola; sedang dalam proses agar dapat dikelola.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Tidak ada areal tanam; 45,72 Ha berupa lahan terbuka dan belukar',
                        'isi' => 'Tidak ada areal tanam; 45,72 Ha berupa lahan terbuka dan belukar.',
                        'status' => 'selesai',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Satya Kisma Usaha',
                'sumber' => 'Luas BA: Buku Pintar halaman 49. Permasalahan: Buku Pintar halaman 49; Memorandum Divisi Proteksi, lampiran halaman 7.',
                'items' => [
                    [
                        'judul' => 'Belum dikelola; sedang dalam proses agar dapat dikelola',
                        'isi' => 'Belum dikelola; sedang dalam proses agar dapat dikelola.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Tidak ada areal tanam kelapa sawit; 875,99 Ha ditanami tanaman selain kelapa sawit',
                        'isi' => 'Tidak ada areal tanam kelapa sawit; 875,99 Ha ditanami tanaman selain kelapa sawit.',
                        'status' => 'selesai',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Sawit Sumbermas Sarana',
                'sumber' => 'Luas BA: Buku Pintar halaman 49. Permasalahan: Buku Pintar halaman 49; Memorandum Divisi Proteksi, lampiran halaman 10.',
                'items' => [
                    [
                        'judul' => 'Belum dikelola; sedang dalam proses agar dapat dikelola',
                        'isi' => 'Belum dikelola; sedang dalam proses agar dapat dikelola.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Tidak ada areal tanam; 79,15 Ha berupa hutan',
                        'isi' => 'Tidak ada areal tanam; 79,15 Ha berupa hutan.',
                        'status' => 'selesai',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Bumilanggeng Perdanatrada',
                'sumber' => 'Luas BA: Buku Pintar halaman 49. Luas klaim: Buku Pintar halaman 57 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 35–38, 49; Memorandum Divisi Proteksi, lampiran halaman 9.',
                'items' => [
                    [
                        'judul' => 'Lahan dikembalikan kepada perusahaan lama melalui skema persetujuan penggunaan kawasan hutan satu kali daur tanaman (Undang-Undang Cipta Kerja Pasal 110B dan Peraturan Pemerintah Nomor 24 Tahun 2021), sehingga lahan yang dikuasai Perusahaan menjadi…',
                        'isi' => 'Lahan dikembalikan kepada perusahaan lama melalui skema persetujuan penggunaan kawasan hutan satu kali daur tanaman (Undang-Undang Cipta Kerja Pasal 110B dan Peraturan Pemerintah Nomor 24 Tahun 2021), sehingga lahan yang dikuasai Perusahaan menjadi 0 Ha (surat Nomor 025/DIRHK/APN/I/2026 tanggal 27 Januari 2026).',
                        'status' => 'selesai',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Kumai Sentosa',
                'sumber' => 'Luas BA: Buku Pintar halaman 49. Permasalahan: Buku Pintar halaman 49.',
                'items' => [
                    [
                        'judul' => 'Lahan Tahap 6; belum dikelola dan sedang dalam proses agar dapat dikelola',
                        'isi' => 'Lahan Tahap 6; belum dikelola dan sedang dalam proses agar dapat dikelola.',
                        'status' => 'selesai',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Rimba Elok',
                'sumber' => 'Luas BA: Buku Pintar halaman 49. Permasalahan: Buku Pintar halaman 49.',
                'items' => [
                    [
                        'judul' => 'Lahan Tahap 7; belum dikelola dan sedang dalam proses agar dapat dikelola',
                        'isi' => 'Lahan Tahap 7; belum dikelola dan sedang dalam proses agar dapat dikelola.',
                        'status' => 'selesai',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Kalimantan Hamparan Sawit',
                'sumber' => 'Luas BA: Buku Pintar halaman 49. Permasalahan: Buku Pintar halaman 44, 49.',
                'items' => [
                    [
                        'judul' => 'Lahan Tahap 7 berupa kewajiban plasma; belum ada berita acara penyerahan dan belum dapat dikelola sampai ada arahan lebih lanjut dari Direksi',
                        'isi' => 'Lahan Tahap 7 berupa kewajiban plasma; belum ada berita acara penyerahan dan belum dapat dikelola sampai ada arahan lebih lanjut dari Direksi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Sumur Pandanwangi (Thp 7)',
                'sumber' => 'Luas BA: Buku Pintar halaman 49. Permasalahan: Buku Pintar halaman 44, 49. 22.045,02 10.559,70 6.088,19',
                'items' => [
                    [
                        'judul' => 'Lahan Tahap 7 berupa kewajiban plasma; belum ada berita acara penyerahan dan belum dapat dikelola sampai ada arahan lebih lanjut dari Direksi',
                        'isi' => 'Lahan Tahap 7 berupa kewajiban plasma; belum ada berita acara penyerahan dan belum dapat dikelola sampai ada arahan lebih lanjut dari Direksi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Kalimantan Sawit Kusuma',
                'sumber' => 'Luas BA: Buku Pintar halaman 50. Luas kemitraan: Buku Pintar halaman 46. Permasalahan: Buku Pintar halaman 35–38, 46, 50.',
                'items' => [
                    [
                        'judul' => 'Status pengelolaan: Kerja Sama Operasional dengan PT Kalimantan Sawit Kusuma hanya seluas 1.558,39 Ha (lahan yang diserahkan sukarela); lahan yang dikuasai sepihak 6.497,53 Ha tidak termasuk kerja sama',
                        'isi' => 'Status: Kerja Sama Operasional dengan PT Kalimantan Sawit Kusuma hanya seluas 1.558,39 Ha (lahan yang diserahkan sukarela); lahan yang dikuasai sepihak 6.497,53 Ha tidak termasuk kerja sama.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Sebanyak 4.638,85 Ha tercatat sebagai lahan kelompok masyarakat',
                        'isi' => 'Sebanyak 4.638,85 Ha tercatat sebagai lahan kelompok masyarakat.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Sukses Karya Mandiri',
                'sumber' => 'Luas BA: Buku Pintar halaman 50. Luas kemitraan: Buku Pintar halaman 46. Luas klaim: Buku Pintar halaman 55 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 50, 55; Memorandum Divisi Proteksi, lampiran halaman 8; Arsip Hubungan Kelembagaan.',
                'items' => [
                    [
                        'judul' => 'Status pengelolaan: Kerja Sama Operasional dengan PT Nusantara Minang Sakato seluas 32 Ha, tetapi hanya 15 Ha yang dapat dikelola karena 17 Ha diklaim masyarakat',
                        'isi' => 'Status: Kerja Sama Operasional dengan PT Nusantara Minang Sakato seluas 32 Ha, tetapi hanya 15 Ha yang dapat dikelola karena 17 Ha diklaim masyarakat.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Lahan kelompok masyarakat 2.763,45 Ha dikuasai masyarakat',
                        'isi' => 'Lahan kelompok masyarakat 2.763,45 Ha dikuasai masyarakat.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Laporan pendampingan pemetaan kebun (21 September 2025) mencatat klaim sekitar 2.763 Ha',
                        'isi' => 'Laporan pendampingan pemetaan kebun (21 September 2025) mencatat klaim sekitar 2.763 Ha.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 17,00 Ha, lahan masyarakat 2.763,45 Ha; kategori digarap/dikuasai masyarakat',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 17,00 Ha, lahan masyarakat 2.763,45 Ha; kategori digarap/dikuasai masyarakat.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Harapan Hibrida Kalbar',
                'sumber' => 'Luas BA: Buku Pintar halaman 50. Luas kemitraan: Buku Pintar halaman 46. Permasalahan: Buku Pintar halaman 35–38, 50.',
                'items' => [
                    [
                        'judul' => 'Status pengelolaan: pengelolaan mandiri oleh PT Selo Emas Agung Abadi; luas yang dikelola 29,19 Ha dari luas berita acara 123,84 Ha karena 94,65 Ha merupakan lahan plasma',
                        'isi' => 'Status: pengelolaan mandiri oleh PT Selo Emas Agung Abadi; luas yang dikelola 29,19 Ha dari luas berita acara 123,84 Ha karena 94,65 Ha merupakan lahan plasma.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Sungai Rangit',
                'sumber' => 'Luas BA: Buku Pintar halaman 50. Luas kemitraan: Buku Pintar halaman 46. Luas klaim: Data Klaim Versi 4 (11 November 2026): 60,00 Ha klaim warga ditambah 617,94 Ha klaim hak guna usaha PT Sungai Rangit. Buku Pintar halaman 55 (posisi 7 Juli 2026) mencatat 60,00 Ha. Permasalahan: Buku Pintar halaman 50, 55, 67; Memorandum Divisi Proteksi, lampiran halaman 8; Data Klaim Versi 4; Arsip Hubungan Kelembagaan; Bahan Rapat Dewan Komisaris, slide 17; Rekap 66 Objek.',
                'items' => [
                    [
                        'judul' => 'Status pengelolaan: dalam proses pengelolaan mandiri oleh PT Infinity Maritim Indonesia',
                        'isi' => 'Status: dalam proses pengelolaan mandiri oleh PT Infinity Maritim Indonesia.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Klaim lahan inti 60,00 Ha oleh masyarakat Desa Kartamulia (Martin, Sekau, Jintun); mediasi belum selesai',
                        'isi' => 'Klaim lahan inti 60,00 Ha oleh masyarakat Desa Kartamulia (Martin, Sekau, Jintun); mediasi belum selesai.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'PT Sungai Rangit mengklaim 617,94 Ha di dalam areal yang dikuasai Satuan Tugas Penertiban Kawasan Hutan sebagai lahan bersertifikat hak guna usaha dan memohon agar dikeluarkan (surat Nomor 1093/SR/IX/26/HQ/GC tanggal 1 Oktober 2026); keputusan…',
                        'isi' => 'PT Sungai Rangit mengklaim 617,94 Ha di dalam areal yang dikuasai Satuan Tugas Penertiban Kawasan Hutan sebagai lahan bersertifikat hak guna usaha dan memohon agar dikeluarkan (surat Nomor 1093/SR/IX/26/HQ/GC tanggal 1 Oktober 2026); keputusan Satuan Tugas masih ditunggu.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Saling lapor: pengaduan Perusahaan atas penguasaan lahan dan pencurian tandan buah segar oleh PT Sungai Rangit (Surat Tanda Penerimaan Laporan Nomor STPL/31/K/IX/2026) dan laporan balik PT Sungai Rangit (30 September 2026) yang menempatkan pihak…',
                        'isi' => 'Saling lapor: pengaduan Perusahaan atas penguasaan lahan dan pencurian tandan buah segar oleh PT Sungai Rangit (Surat Tanda Penerimaan Laporan Nomor STPL/31/K/IX/2026) dan laporan balik PT Sungai Rangit (30 September 2026) yang menempatkan pihak Perusahaan dan mitranya sebagai terlapor di Kepolisian Resor Sukamara.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Pencurian tandan buah segar di Divisi 4 pada 25 Oktober 2026 oleh 7 pelaku (Laporan Polisi Nomor LP/B/7, 8, dan 9/X/2026 di Kepolisian Resor Sukamara); 2 tersangka mengajukan permohonan keadilan restoratif',
                        'isi' => 'Pencurian tandan buah segar di Divisi 4 pada 25 Oktober 2026 oleh 7 pelaku (Laporan Polisi Nomor LP/B/7, 8, dan 9/X/2026 di Kepolisian Resor Sukamara); 2 tersangka mengajukan permohonan keadilan restoratif.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Pembongkaran barak/rumah eks PT Sungai Rangit oleh karyawan PT Sungai Rangit (Oktober 2026)',
                        'isi' => 'Pembongkaran barak/rumah eks PT Sungai Rangit oleh karyawan PT Sungai Rangit (Oktober 2026).',
                        'status' => 'open',
                    ],
                    [
                        'judul' => '5 laporan polisi/pengaduan (4 sudah ditindaklanjuti, 1 diselesaikan melalui keadilan restoratif); kerugian tercatat Rp18.452.500',
                        'isi' => '5 laporan polisi/pengaduan (4 sudah ditindaklanjuti, 1 diselesaikan melalui keadilan restoratif); kerugian tercatat Rp18.452.500.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Termasuk objek prioritas pertama penanganan klaim dan pencurian',
                        'isi' => 'Termasuk objek prioritas pertama penanganan klaim dan pencurian.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 60,00 Ha; kategori diklaim masyarakat',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 60,00 Ha; kategori diklaim masyarakat.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Usaha Agro Indonesia',
                'sumber' => 'Luas BA: Buku Pintar halaman 50. Luas kemitraan: Buku Pintar halaman 46. Luas klaim: Data Klaim Versi 4 (11 November 2026): tidak ada klaim luasan tercatat. Permasalahan: Buku Pintar halaman 50; Memorandum Divisi Proteksi, lampiran halaman 8; Data Klaim Versi 4; Arsip Hubungan Kelembagaan; Bahan Rapat Dewan Komisaris, slide 17; Rekap 66 Objek.',
                'items' => [
                    [
                        'judul' => 'Status pengelolaan: dalam proses pengelolaan mandiri oleh CV Betuah Sawit Raya',
                        'isi' => 'Status: dalam proses pengelolaan mandiri oleh CV Betuah Sawit Raya.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Tidak ada klaim luasan yang tercatat',
                        'isi' => 'Tidak ada klaim luasan yang tercatat.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Pembongkaran bangunan di areal eks PT Usaha Agro Indonesia (Oktober 2026) dan kejadian kebakaran hutan dan lahan yang dilaporkan ke Kepolisian Sektor Kotawaringin Lama',
                        'isi' => 'Pembongkaran bangunan di areal eks PT Usaha Agro Indonesia (Oktober 2026) dan kejadian kebakaran hutan dan lahan yang dilaporkan ke Kepolisian Sektor Kotawaringin Lama.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => '1 laporan polisi/pengaduan (sudah ditindaklanjuti)',
                        'isi' => '1 laporan polisi/pengaduan (sudah ditindaklanjuti).',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Termasuk objek prioritas kedua penanganan klaim dan pencurian',
                        'isi' => 'Termasuk objek prioritas kedua penanganan klaim dan pencurian.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks Koperasi Jorong Rayo (PT SKM)',
                'sumber' => 'Luas BA: Buku Pintar halaman 50. Luas klaim: Buku Pintar halaman 55 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 50, 55; Memorandum Divisi Proteksi, lampiran halaman 8.',
                'items' => [
                    [
                        'judul' => 'Kerja sama dengan PT Nusantara Minang Sakato batal karena Koperasi Jorong Rayo menolak menyerahkan lahannya (laporan khusus 5 Oktober 2025); terdapat berita acara penolakan masyarakat; lahan dikuasai dan digarap masyarakat; potensi konflik tinggi',
                        'isi' => 'Kerja sama dengan PT Nusantara Minang Sakato batal karena Koperasi Jorong Rayo menolak menyerahkan lahannya (laporan khusus 5 Oktober 2025); terdapat berita acara penolakan masyarakat; lahan dikuasai dan digarap masyarakat; potensi konflik tinggi.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 359,58 Ha; kategori digarap/dikuasai masyarakat',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 359,58 Ha; kategori digarap/dikuasai masyarakat.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks KUD Beringin Jaya (PT KSK)',
                'sumber' => 'Luas BA: Buku Pintar halaman 50. Luas klaim: Buku Pintar halaman 56 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 50, 56; Memorandum Divisi Proteksi, lampiran halaman 12.',
                'items' => [
                    [
                        'judul' => 'Tidak dapat dikerjasamakan karena lahan anggota koperasi sudah bersertifikat hak milik dan digarap masyarakat; rencana kerja sama dengan PT CBSP (21 November 2025) batal',
                        'isi' => 'Tidak dapat dikerjasamakan karena lahan anggota koperasi sudah bersertifikat hak milik dan digarap masyarakat; rencana kerja sama dengan PT CBSP (21 November 2025) batal.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 1.858,68 Ha; kategori digarap/dikuasai masyarakat',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 1.858,68 Ha; kategori digarap/dikuasai masyarakat.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Graha Cakramulia',
                'sumber' => 'Luas BA: Buku Pintar halaman 50. Luas klaim: Buku Pintar halaman 56 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 50, 56; Memorandum Divisi Proteksi, lampiran halaman 10.',
                'items' => [
                    [
                        'judul' => 'Tidak dapat dikerjasamakan: 29,40 Ha berupa kebun yang digarap masyarakat dan 69,20 Ha berupa cadas dan batu karang',
                        'isi' => 'Tidak dapat dikerjasamakan: 29,40 Ha berupa kebun yang digarap masyarakat dan 69,20 Ha berupa cadas dan batu karang.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 29,40 Ha; kategori digarap/dikuasai masyarakat',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 29,40 Ha; kategori digarap/dikuasai masyarakat.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Menthobi Makmur Lestari',
                'sumber' => 'Luas BA: Buku Pintar halaman 50. Permasalahan: Buku Pintar halaman 50; Memorandum Divisi Proteksi, lampiran halaman 8.',
                'items' => [
                    [
                        'judul' => 'Belum dikelola; sedang dalam proses agar dapat dikelola',
                        'isi' => 'Belum dikelola; sedang dalam proses agar dapat dikelola.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Tidak ada areal tanam; 52,67 Ha berupa lahan terbuka dan belukar',
                        'isi' => 'Tidak ada areal tanam; 52,67 Ha berupa lahan terbuka dan belukar.',
                        'status' => 'selesai',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Sumber Mahardhika Graha',
                'sumber' => 'Luas BA: Buku Pintar halaman 50. Luas klaim: Buku Pintar halaman 56 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 50, 56; Memorandum Divisi Proteksi, lampiran halaman 10.',
                'items' => [
                    [
                        'judul' => 'Belum dikelola; sedang dalam proses agar dapat dikelola',
                        'isi' => 'Belum dikelola; sedang dalam proses agar dapat dikelola.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Areal tanam 43,11 Ha seluruhnya kebun kelompok masyarakat; sisanya 135,58 Ha bukan areal tanam; ada penolakan masyarakat',
                        'isi' => 'Areal tanam 43,11 Ha seluruhnya kebun kelompok masyarakat; sisanya 135,58 Ha bukan areal tanam; ada penolakan masyarakat.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 43,11 Ha; kategori belum cukup informasi',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 43,11 Ha; kategori belum cukup informasi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks Koperasi Unit Desa Mitra Kecubung Indah',
                'sumber' => 'Luas BA: Buku Pintar halaman 50. Permasalahan: Buku Pintar halaman 35–38, 50; Memorandum Divisi Proteksi, lampiran halaman 24.',
                'items' => [
                    [
                        'judul' => 'Lahan Tahap 5 yang belum memiliki berita acara penyerahan; lokasinya belum teridentifikasi sehingga untuk sementara dimasukkan ke areal bukan tanam/hutan',
                        'isi' => 'Lahan Tahap 5 yang belum memiliki berita acara penyerahan; lokasinya belum teridentifikasi sehingga untuk sementara dimasukkan ke areal bukan tanam/hutan.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Pelataran Sukses Abadi (KUD Koperasi Bentang)',
                'sumber' => 'Luas BA: Buku Pintar halaman 50. Permasalahan: Buku Pintar halaman 35–38, 50; Memorandum Divisi Proteksi, lampiran halaman 24.',
                'items' => [
                    [
                        'judul' => 'Lahan Tahap 5 yang belum memiliki berita acara penyerahan; lokasinya belum teridentifikasi sehingga untuk sementara dimasukkan ke areal bukan tanam/hutan',
                        'isi' => 'Lahan Tahap 5 yang belum memiliki berita acara penyerahan; lokasinya belum teridentifikasi sehingga untuk sementara dimasukkan ke areal bukan tanam/hutan.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Kalimantan Sawit Kusuma (Thp 7)',
                'sumber' => 'Luas BA: Buku Pintar halaman 50. Permasalahan: Buku Pintar halaman 44, 50.',
                'items' => [
                    [
                        'judul' => 'Lahan Tahap 7 berupa kewajiban plasma; belum ada berita acara penyerahan dan belum dapat dikelola sampai ada arahan lebih lanjut dari Direksi',
                        'isi' => 'Lahan Tahap 7 berupa kewajiban plasma; belum ada berita acara penyerahan dan belum dapat dikelola sampai ada arahan lebih lanjut dari Direksi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks Koperasi Mitra Tani Sejahtera',
                'sumber' => 'Luas BA: Buku Pintar halaman 50. Permasalahan: Buku Pintar halaman 44, 50.',
                'items' => [
                    [
                        'judul' => 'Lahan Tahap 7 berupa kewajiban plasma; belum ada berita acara penyerahan dan belum dapat dikelola sampai ada arahan lebih lanjut dari Direksi',
                        'isi' => 'Lahan Tahap 7 berupa kewajiban plasma; belum ada berita acara penyerahan dan belum dapat dikelola sampai ada arahan lebih lanjut dari Direksi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Sukses Karya Mandiri (Thp 7)',
                'sumber' => 'Luas BA: Buku Pintar halaman 50. Permasalahan: Buku Pintar halaman 44, 50; Memorandum Divisi Proteksi, lampiran halaman 29.',
                'items' => [
                    [
                        'judul' => 'Lahan Tahap 7 berupa kewajiban plasma; belum ada berita acara penyerahan dan belum dapat dikelola sampai ada arahan lebih lanjut dari Direksi',
                        'isi' => 'Lahan Tahap 7 berupa kewajiban plasma; belum ada berita acara penyerahan dan belum dapat dikelola sampai ada arahan lebih lanjut dari Direksi.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Tercatat ada penolakan masyarakat, sama seperti lahan PT Sukses Karya Mandiri Tahap 3',
                        'isi' => 'Tercatat ada penolakan masyarakat, sama seperti lahan PT Sukses Karya Mandiri Tahap 3.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Sumber Mahardhika Graha (Thp 7)',
                'sumber' => 'Luas BA: Buku Pintar halaman 50. Permasalahan: Buku Pintar halaman 44, 50. 29.476,37 12.291,36 5.749,16',
                'items' => [
                    [
                        'judul' => 'Lahan Tahap 7 berupa kewajiban plasma; belum ada berita acara penyerahan dan belum dapat dikelola sampai ada arahan lebih lanjut dari Direksi',
                        'isi' => 'Lahan Tahap 7 berupa kewajiban plasma; belum ada berita acara penyerahan dan belum dapat dikelola sampai ada arahan lebih lanjut dari Direksi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Putra Pendawa Lima',
                'sumber' => 'Luas BA: Buku Pintar halaman 51. Luas kemitraan: Buku Pintar halaman 46. Permasalahan: Buku Pintar halaman 51; Memorandum Divisi Proteksi, lampiran halaman 9.',
                'items' => [
                    [
                        'judul' => 'Status pengelolaan: Kerja Sama Operasional dengan PT Denafa Borneo Lestari Utama',
                        'isi' => 'Status: Kerja Sama Operasional dengan PT Denafa Borneo Lestari Utama.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Tidak ada permasalahan yang tercatat',
                        'isi' => 'Tidak ada permasalahan yang tercatat.',
                        'status' => 'selesai',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Nirmala Agro Lestari',
                'sumber' => 'Luas BA: Buku Pintar halaman 51. Luas kemitraan: Buku Pintar halaman 46. Luas klaim: Buku Pintar halaman 56 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 35–38, 47, 51, 56; Arsip Hubungan Kelembagaan; Rekap 66 Objek.',
                'items' => [
                    [
                        'judul' => 'Status pengelolaan: pengelolaan mandiri oleh CV Talawang Nusantara, tetapi belum beroperasi dan belum berproduksi karena penolakan warga sekitar kebun',
                        'isi' => 'Status: pengelolaan mandiri oleh CV Talawang Nusantara, tetapi belum beroperasi dan belum berproduksi karena penolakan warga sekitar kebun.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Lahan masyarakat 27,20 Ha dan lahan inti 15,73 Ha',
                        'isi' => 'Lahan masyarakat 27,20 Ha dan lahan inti 15,73 Ha.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Laporan kondisi sosial dari CV Talawang Nusantara (surat Nomor 002/SKSP- TNT/APN/IX/2026)',
                        'isi' => 'Laporan kondisi sosial dari CV Talawang Nusantara (surat Nomor 002/SKSP- TNT/APN/IX/2026).',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Termasuk objek prioritas kedua penanganan klaim dan pencurian',
                        'isi' => 'Termasuk objek prioritas kedua penanganan klaim dan pencurian.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 15,73 Ha, lahan masyarakat 27,20 Ha; kategori belum cukup informasi',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 15,73 Ha, lahan masyarakat 27,20 Ha; kategori belum cukup informasi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT First Lamandau Timber International',
                'sumber' => 'Luas BA: Buku Pintar halaman 51. Luas kemitraan: Buku Pintar halaman 46. Luas klaim: Buku Pintar halaman 56 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 46, 51.',
                'items' => [
                    [
                        'judul' => 'Status pengelolaan: pengelolaan mandiri oleh CV Talawang Nusantara',
                        'isi' => 'Status: pengelolaan mandiri oleh CV Talawang Nusantara.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Berdasarkan laporan awal dari pihak PT First Lamandau Timber International, 10,03 Ha dikuasai masyarakat sehingga yang dapat dipanen 28,97 Ha',
                        'isi' => 'Berdasarkan laporan awal dari pihak PT First Lamandau Timber International, 10,03 Ha dikuasai masyarakat sehingga yang dapat dipanen 28,97 Ha.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 39,00 Ha; kategori belum cukup informasi',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 39,00 Ha; kategori belum cukup informasi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Sawit Lamandau Raya',
                'sumber' => 'Luas BA: Buku Pintar halaman 51. Luas kemitraan: Buku Pintar halaman 46. Luas klaim: Buku Pintar halaman 56 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 47, 51, 56; Memorandum Divisi Proteksi, lampiran halaman 10.',
                'items' => [
                    [
                        'judul' => 'Status pengelolaan: pengelolaan mandiri oleh CV Putra Mandiri, tetapi belum beroperasi dan belum berproduksi (persiapan tenaga kerja, sarana, dan prasarana)',
                        'isi' => 'Status: pengelolaan mandiri oleh CV Putra Mandiri, tetapi belum beroperasi dan belum berproduksi (persiapan tenaga kerja, sarana, dan prasarana).',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Terdapat lahan masyarakat 20,00 Ha di dalam areal; areal tanam lahan inti hanya 10,00 Ha',
                        'isi' => 'Terdapat lahan masyarakat 20,00 Ha di dalam areal; areal tanam lahan inti hanya 10,00 Ha.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 10,00 Ha, lahan masyarakat 20,00 Ha; kategori belum cukup informasi',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 10,00 Ha, lahan masyarakat 20,00 Ha; kategori belum cukup informasi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Sawit Mandiri Lestari (CBI)',
                'sumber' => 'Luas BA: Buku Pintar halaman 51. Luas kemitraan: Buku Pintar halaman 46. Luas klaim: Buku Pintar halaman 57 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 47, 51, 57; Memorandum Divisi Proteksi, lampiran halaman 15.',
                'items' => [
                    [
                        'judul' => 'Status pengelolaan: pengelolaan mandiri oleh CV Putra Mandiri, tetapi belum beroperasi dan belum berproduksi (persiapan tenaga kerja, sarana, dan prasarana)',
                        'isi' => 'Status: pengelolaan mandiri oleh CV Putra Mandiri, tetapi belum beroperasi dan belum berproduksi (persiapan tenaga kerja, sarana, dan prasarana).',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Lahan 29,19 Ha merupakan milik plasma Bapak Joko Permana; yang bersangkutan mengakui 10 Ha sebagai plasma mandiri; terdapat permasalahan legalitas',
                        'isi' => 'Lahan 29,19 Ha merupakan milik plasma Bapak Joko Permana; yang bersangkutan mengakui 10 Ha sebagai plasma mandiri; terdapat permasalahan legalitas.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 29,19 Ha; kategori diklaim masyarakat',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 29,19 Ha; kategori diklaim masyarakat.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks Koperasi Bukit Lumut Sejahtera (PT FLTI)',
                'sumber' => 'Luas BA: Buku Pintar halaman 51. Luas klaim: Buku Pintar halaman 56 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 51, 56; Memorandum Divisi Proteksi, lampiran halaman 12.',
                'items' => [
                    [
                        'judul' => 'Belum dikelola; sedang dalam proses agar dapat dikelola',
                        'isi' => 'Belum dikelola; sedang dalam proses agar dapat dikelola.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Seluruh 102,40 Ha merupakan lahan kelompok masyarakat; posisi 7 Juli 2026 dalam proses pengajuan kerja sama',
                        'isi' => 'Seluruh 102,40 Ha merupakan lahan kelompok masyarakat; posisi 7 Juli 2026 dalam proses pengajuan kerja sama.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 102,40 Ha; kategori belum cukup informasi',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 102,40 Ha; kategori belum cukup informasi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks Koperasi Guna Wana Sejahtera B (PT FLTI)',
                'sumber' => 'Luas BA: Buku Pintar halaman 51. Luas klaim: Buku Pintar halaman 57 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 51; Memorandum Divisi Proteksi, lampiran halaman 12.',
                'items' => [
                    [
                        'judul' => 'Belum dikelola karena masyarakat menolak kerja sama; seluruh 28,93 Ha merupakan lahan kelompok masyarakat',
                        'isi' => 'Belum dikelola karena masyarakat menolak kerja sama; seluruh 28,93 Ha merupakan lahan kelompok masyarakat.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 28,93 Ha; kategori belum cukup informasi',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 28,93 Ha; kategori belum cukup informasi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks Koperasi Tiga Putera Bungou (PT FLTI)',
                'sumber' => 'Luas BA: Buku Pintar halaman 51. Luas klaim: Buku Pintar halaman 57 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 51; Memorandum Divisi Proteksi, lampiran halaman 12.',
                'items' => [
                    [
                        'judul' => 'Belum dikelola karena masyarakat menolak kerja sama; seluruh 80,99 Ha merupakan kebun kelompok masyarakat',
                        'isi' => 'Belum dikelola karena masyarakat menolak kerja sama; seluruh 80,99 Ha merupakan kebun kelompok masyarakat.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 80,99 Ha; kategori belum cukup informasi',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 80,99 Ha; kategori belum cukup informasi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Ahmad Saleh Perkasa',
                'sumber' => 'Luas BA: Buku Pintar halaman 51. Luas klaim: Buku Pintar halaman 56 (posisi 7 Juli 2026), dicatat gabungan untuk PT Ahmad Saleh Perkasa. Permasalahan: Buku Pintar halaman 51, 56; Memorandum Divisi Proteksi, lampiran halaman 10; Data Klaim Versi 4.',
                'items' => [
                    [
                        'judul' => '[Bagian B (Lamandau)] Belum dikelola; sedang dalam proses agar dapat dikelola',
                        'isi' => 'Belum dikelola; sedang dalam proses agar dapat dikelola.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => '[Bagian B (Lamandau)] Bagian B dari PT Ahmad Saleh Perkasa (wilayah Kabupaten Lamandau). Seluruh areal dalam berita acara tercatat bukan areal tanam, tetapi citra satelit mendeteksi kelapa sawit sekitar 771 Ha (untuk PT Ahmad Saleh Perkasa secara keseluruhan) yang…',
                        'isi' => 'Bagian B dari PT Ahmad Saleh Perkasa (wilayah Kabupaten Lamandau). Seluruh areal dalam berita acara tercatat bukan areal tanam, tetapi citra satelit mendeteksi kelapa sawit sekitar 771 Ha (untuk PT Ahmad Saleh Perkasa secara keseluruhan) yang digarap masyarakat; papan nama Satuan Tugas berada di luar areal.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Berkat Prima Sejati',
                'sumber' => 'Luas BA: Buku Pintar halaman 51. Luas klaim: Buku Pintar halaman 57 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 51, 57; Memorandum Divisi Proteksi, lampiran halaman 15; Data Klaim Versi 4.',
                'items' => [
                    [
                        'judul' => 'Belum dikelola; sedang dalam proses agar dapat dikelola',
                        'isi' => 'Belum dikelola; sedang dalam proses agar dapat dikelola.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Tidak ada PT Berkat Prima Sejati di lokasi; areal tanam 2.500,00 Ha milik dan digarap masyarakat; ada penolakan masyarakat',
                        'isi' => 'Tidak ada PT Berkat Prima Sejati di lokasi; areal tanam 2.500,00 Ha milik dan digarap masyarakat; ada penolakan masyarakat.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Komposisi lahan berbeda dengan data Januari 2026 (tanaman masyarakat 622,66 Ha dan hutan 2.949,96 Ha)',
                        'isi' => 'Komposisi lahan berbeda dengan data Januari 2026 (tanaman masyarakat 622,66 Ha dan hutan 2.949,96 Ha).',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 2.500,00 Ha; kategori digarap/dikuasai masyarakat',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 2.500,00 Ha; kategori digarap/dikuasai masyarakat.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Gema Reksa Mekarsari',
                'sumber' => 'Luas BA: Buku Pintar halaman 51. Luas klaim: Buku Pintar halaman 57 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 51; Memorandum Divisi Proteksi, lampiran halaman 15.',
                'items' => [
                    [
                        'judul' => 'Belum dikelola; sedang dalam proses agar dapat dikelola',
                        'isi' => 'Belum dikelola; sedang dalam proses agar dapat dikelola.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Areal tanam lahan inti 4,89 Ha',
                        'isi' => 'Areal tanam lahan inti 4,89 Ha.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 4,89 Ha; kategori belum cukup informasi',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 4,89 Ha; kategori belum cukup informasi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Menthobi Mitra Lestari',
                'sumber' => 'Luas BA: Buku Pintar halaman 51. Luas klaim: Data Klaim Versi 4 (11 November 2026): 2.184,98 Ha pada Buku Pintar halaman 55 (posisi 7 Juli 2026) dikurangi 986,98 Ha lahan inti yang diagunkan. Permasalahan: Buku Pintar halaman 35–38, 51, 55; Memorandum Divisi Proteksi, lampiran halaman 8.',
                'items' => [
                    [
                        'judul' => 'Belum dikelola; sedang dalam proses agar dapat dikelola',
                        'isi' => 'Belum dikelola; sedang dalam proses agar dapat dikelola.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Lahan inti 986,98 Ha diagunkan oleh perusahaan lama ke Bank Negara Indonesia (perjanjian Nomor 002/BMM/PK-KI/2019) sehingga belum dapat dikuasai kembali; luas ini sudah dikeluarkan dari luas berita acara pada Buku Pintar',
                        'isi' => 'Lahan inti 986,98 Ha diagunkan oleh perusahaan lama ke Bank Negara Indonesia (perjanjian Nomor 002/BMM/PK-KI/2019) sehingga belum dapat dikuasai kembali; luas ini sudah dikeluarkan dari luas berita acara pada Buku Pintar.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Posisi 7 Juli 2026: lahan plasma 228,00 Ha dan kebun masyarakat 970,00 Ha masuk data klaim/okupasi',
                        'isi' => 'Posisi 7 Juli 2026: lahan plasma 228,00 Ha dan kebun masyarakat 970,00 Ha masuk data klaim/okupasi.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 986,98 Ha, plasma 228,00 Ha, lahan masyarakat 970,00 Ha; kategori belum cukup informasi',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 986,98 Ha, plasma 228,00 Ha, lahan masyarakat 970,00 Ha; kategori belum cukup informasi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Menthobi Mitra Sentosa',
                'sumber' => 'Luas BA: Buku Pintar halaman 51. Luas klaim: Buku Pintar halaman 55 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 51, 55; Memorandum Divisi Proteksi, lampiran halaman 8.',
                'items' => [
                    [
                        'judul' => 'Belum dikelola; sedang dalam proses agar dapat dikelola',
                        'isi' => 'Belum dikelola; sedang dalam proses agar dapat dikelola.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Areal tanam 33,89 Ha merupakan kebun kelompok masyarakat; ada penolakan masyarakat',
                        'isi' => 'Areal tanam 33,89 Ha merupakan kebun kelompok masyarakat; ada penolakan masyarakat.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 33,89 Ha; kategori belum cukup informasi',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 33,89 Ha; kategori belum cukup informasi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Mirza Pratama Putra',
                'sumber' => 'Luas BA: Buku Pintar halaman 51. Luas klaim: Buku Pintar halaman 56 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 51, 56; Memorandum Divisi Proteksi, lampiran halaman 10.',
                'items' => [
                    [
                        'judul' => 'Belum dikelola; sedang dalam proses agar dapat dikelola',
                        'isi' => 'Belum dikelola; sedang dalam proses agar dapat dikelola.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Seluruh areal 1.057,51 Ha merupakan kebun yang digarap kelompok masyarakat',
                        'isi' => 'Seluruh areal 1.057,51 Ha merupakan kebun yang digarap kelompok masyarakat.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 1.057,51 Ha; kategori digarap/dikuasai masyarakat',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 1.057,51 Ha; kategori digarap/dikuasai masyarakat.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Sawit Multi Utama',
                'sumber' => 'Luas BA: Buku Pintar halaman 51. Luas klaim: Buku Pintar halaman 56 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 51, 56; Memorandum Divisi Proteksi, lampiran halaman 10.',
                'items' => [
                    [
                        'judul' => 'Belum dikelola; sedang dalam proses agar dapat dikelola',
                        'isi' => 'Belum dikelola; sedang dalam proses agar dapat dikelola.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Areal tanam 41,65 Ha seluruhnya kebun kelompok masyarakat; sisanya 913,99 Ha bukan areal tanam',
                        'isi' => 'Areal tanam 41,65 Ha seluruhnya kebun kelompok masyarakat; sisanya 913,99 Ha bukan areal tanam.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 41,65 Ha; kategori belum cukup informasi',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 41,65 Ha; kategori belum cukup informasi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Tanjung Sawit Abadi (CBI)',
                'sumber' => 'Luas BA: Buku Pintar halaman 51. Luas klaim: Buku Pintar halaman 56 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 51, 56; Memorandum Divisi Proteksi, lampiran halaman 11.',
                'items' => [
                    [
                        'judul' => 'Belum dikelola; sedang dalam proses agar dapat dikelola',
                        'isi' => 'Belum dikelola; sedang dalam proses agar dapat dikelola.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Seluruh areal 703,47 Ha merupakan kebun yang digarap masyarakat; papan nama Satuan Tugas belum terpasang',
                        'isi' => 'Seluruh areal 703,47 Ha merupakan kebun yang digarap masyarakat; papan nama Satuan Tugas belum terpasang.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 703,47 Ha; kategori digarap/dikuasai masyarakat',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 703,47 Ha; kategori digarap/dikuasai masyarakat.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Amprah Mitra Jaya',
                'sumber' => 'Luas BA: Buku Pintar halaman 51. Permasalahan: Buku Pintar halaman 51.',
                'items' => [
                    [
                        'judul' => 'Lahan Tahap 7; belum dikelola dan sedang dalam proses agar dapat dikelola',
                        'isi' => 'Lahan Tahap 7; belum dikelola dan sedang dalam proses agar dapat dikelola.',
                        'status' => 'selesai',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Pancaran Wananusa',
                'sumber' => 'Luas BA: Buku Pintar halaman 51. Permasalahan: Buku Pintar halaman 51.',
                'items' => [
                    [
                        'judul' => 'Lahan Tahap 7; belum dikelola dan sedang dalam proses agar dapat dikelola',
                        'isi' => 'Lahan Tahap 7; belum dikelola dan sedang dalam proses agar dapat dikelola.',
                        'status' => 'selesai',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Menthobi Mitra Lestari (Thp 7)',
                'sumber' => 'Luas BA: Buku Pintar halaman 51. Permasalahan: Buku Pintar halaman 44, 51.',
                'items' => [
                    [
                        'judul' => 'Lahan Tahap 7 berupa kewajiban plasma; belum ada berita acara penyerahan dan belum dapat dikelola sampai ada arahan lebih lanjut dari Direksi',
                        'isi' => 'Lahan Tahap 7 berupa kewajiban plasma; belum ada berita acara penyerahan dan belum dapat dikelola sampai ada arahan lebih lanjut dari Direksi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Nirmala Agro Lestari (Thp 7)',
                'sumber' => 'Luas BA: Buku Pintar halaman 51. Permasalahan: Buku Pintar halaman 44, 51.',
                'items' => [
                    [
                        'judul' => 'Lahan Tahap 7 berupa kewajiban plasma; belum ada berita acara penyerahan dan belum dapat dikelola sampai ada arahan lebih lanjut dari Direksi',
                        'isi' => 'Lahan Tahap 7 berupa kewajiban plasma; belum ada berita acara penyerahan dan belum dapat dikelola sampai ada arahan lebih lanjut dari Direksi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Sawit Lamandau Raya (Thp 7)',
                'sumber' => 'Luas BA: Buku Pintar halaman 51. Permasalahan: Buku Pintar halaman 44, 51.',
                'items' => [
                    [
                        'judul' => 'Lahan Tahap 7 berupa kewajiban plasma; belum ada berita acara penyerahan dan belum dapat dikelola sampai ada arahan lebih lanjut dari Direksi',
                        'isi' => 'Lahan Tahap 7 berupa kewajiban plasma; belum ada berita acara penyerahan dan belum dapat dikelola sampai ada arahan lebih lanjut dari Direksi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Sawit Mandiri Lestari (Thp 7)',
                'sumber' => 'Luas BA: Buku Pintar halaman 51. Permasalahan: Buku Pintar halaman 44, 51.',
                'items' => [
                    [
                        'judul' => 'Lahan Tahap 7 berupa kewajiban plasma; belum ada berita acara penyerahan dan belum dapat dikelola sampai ada arahan lebih lanjut dari Direksi',
                        'isi' => 'Lahan Tahap 7 berupa kewajiban plasma; belum ada berita acara penyerahan dan belum dapat dikelola sampai ada arahan lebih lanjut dari Direksi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Sawit Multi Utama (Thp 7)',
                'sumber' => 'Luas BA: Buku Pintar halaman 51. Permasalahan: Buku Pintar halaman 44, 51. 36.887,87 6.105,11 5.892,85',
                'items' => [
                    [
                        'judul' => 'Lahan Tahap 7 berupa kewajiban plasma; belum ada berita acara penyerahan dan belum dapat dikelola sampai ada arahan lebih lanjut dari Direksi',
                        'isi' => 'Lahan Tahap 7 berupa kewajiban plasma; belum ada berita acara penyerahan dan belum dapat dikelola sampai ada arahan lebih lanjut dari Direksi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Agrokarya Prima Lestari',
                'sumber' => 'Luas BA: Buku Pintar halaman 52. Luas kemitraan: Buku Pintar halaman 46. Luas klaim: Bahan Rapat Dewan Komisaris (4 November 2026), slide 15. Buku Pintar halaman 55 (posisi 7 Juli 2026) mencatat 2.150,77 Ha. Permasalahan: Buku Pintar halaman 52, 55, 67; Memorandum Divisi Proteksi, lampiran halaman 9; Rekap 66 Objek; Data Klaim Versi 4; Bahan Rapat Dewan Komisaris, slide 17; Arsip Hubungan Kelembagaan.',
                'items' => [
                    [
                        'judul' => 'Status pengelolaan: pengelolaan mandiri oleh PT Nusantara Minang Sakato dan Koperasi Tilap Mandiri Sejahtera',
                        'isi' => 'Status: pengelolaan mandiri oleh PT Nusantara Minang Sakato dan Koperasi Tilap Mandiri Sejahtera.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Lahan inti 2.150,77 Ha masuk kategori dijarah: pencurian buah dan klaim lahan oleh masyarakat sekitar; potensi konflik tinggi',
                        'isi' => 'Lahan inti 2.150,77 Ha masuk kategori dijarah: pencurian buah dan klaim lahan oleh masyarakat sekitar; potensi konflik tinggi.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Data Distrik Manager (laporan Nomor 031/DM tanggal 12 Agustus 2026): 12 pengklaim bernama dengan total 1.304,66 Ha',
                        'isi' => 'Data Distrik Manager (laporan Nomor 031/DM tanggal 12 Agustus 2026): 12 pengklaim bernama dengan total 1.304,66 Ha.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Pencurian buah masih terjadi; data legal dan peta digital (shapefile) enclave belum lengkap; personel kebun belum lengkap; belum ada kendaraan operasional dan patroli',
                        'isi' => 'Pencurian buah masih terjadi; data legal dan peta digital (shapefile) enclave belum lengkap; personel kebun belum lengkap; belum ada kendaraan operasional dan patroli.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => '3 laporan polisi/pengaduan (1 sudah ditindaklanjuti, 2 belum); kerugian tercatat Rp1.400.170',
                        'isi' => '3 laporan polisi/pengaduan (1 sudah ditindaklanjuti, 2 belum); kerugian tercatat Rp1.400.170.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Pengaduan dugaan penggelapan dana hasil penjualan tandan buah segar oleh Koperasi Tilap Mandiri Sejahtera ke Direktorat Reserse Kriminal Umum Kepolisian Daerah Kalimantan Tengah (surat Nomor 333/9CRO/X/2026)',
                        'isi' => 'Pengaduan dugaan penggelapan dana hasil penjualan tandan buah segar oleh Koperasi Tilap Mandiri Sejahtera ke Direktorat Reserse Kriminal Umum Kepolisian Daerah Kalimantan Tengah (surat Nomor 333/9CRO/X/2026).',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Riwayat: pendudukan oleh warga Desa Tumbang Tilap (6 Februari 2026) dan pergantian mitra pengelola berulang sejak 2025',
                        'isi' => 'Riwayat: pendudukan oleh warga Desa Tumbang Tilap (6 Februari 2026) dan pergantian mitra pengelola berulang sejak 2025.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Termasuk objek prioritas pertama penanganan klaim dan pencurian',
                        'isi' => 'Termasuk objek prioritas pertama penanganan klaim dan pencurian.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 2.150,77 Ha; kategori dijarah',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 2.150,77 Ha; kategori dijarah.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Karya Makmur Sejahtera',
                'sumber' => 'Luas BA: Buku Pintar halaman 52. Luas kemitraan: Buku Pintar halaman 46. Luas klaim: Bahan Rapat Dewan Komisaris (4 November 2026), slide 15. Buku Pintar halaman 56 (posisi 7 Juli 2026) mencatat 711,50 Ha. Permasalahan: Buku Pintar halaman 35–38, 52, 56, 67; Memorandum Divisi Proteksi, lampiran halaman 9; Rekap 66 Objek; Arsip Hubungan Kelembagaan; Bahan Rapat Dewan Komisaris, slide 17.',
                'items' => [
                    [
                        'judul' => 'Status pengelolaan: Kerja Sama Operasional dengan PT Karya Makmur Harapan Lestari (Goodhope Group)',
                        'isi' => 'Status: Kerja Sama Operasional dengan PT Karya Makmur Harapan Lestari (Goodhope Group).',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Klaim lahan inti oleh 6 kelompok (Bapak Sempung dan kawan-kawan, Desa Tumbang Panyuhuan, Kecamatan Bukit Santuai) seluas 711,50 Ha',
                        'isi' => 'Klaim lahan inti oleh 6 kelompok (Bapak Sempung dan kawan-kawan, Desa Tumbang Panyuhuan, Kecamatan Bukit Santuai) seluas 711,50 Ha.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Masyarakat memasang patok, memanen sendiri, membangun pondok pemanen, dan mencuri buah',
                        'isi' => 'Masyarakat memasang patok, memanen sendiri, membangun pondok pemanen, dan mencuri buah.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Keenam kelompok pengklaim memberi kuasa kepada organisasi Tarik Borneo Bangkule Rajang (Pasukan Merah); penjarahan tandan buah segar sekitar 20 mobil bak terbuka per malam dengan senjata tajam',
                        'isi' => 'Keenam kelompok pengklaim memberi kuasa kepada organisasi Tarik Borneo Bangkule Rajang (Pasukan Merah); penjarahan tandan buah segar sekitar 20 mobil bak terbuka per malam dengan senjata tajam.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Penembakan dengan senjata rakitan ke mobil manajer PT Karya Makmur Sejahtera (6 Mei 2026)',
                        'isi' => 'Penembakan dengan senjata rakitan ke mobil manajer PT Karya Makmur Sejahtera (6 Mei 2026).',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Gugatan perbuatan melawan hukum perkara Nomor 82/Pdt.G/2026/PN Spt di Pengadilan Negeri Sampit (Sempung dan kawan-kawan, tanah adat 516,09 Ha; PT Agrinas Palma Nusantara sebagai Tergugat VI) dalam tahap mediasi; Laporan Polisi Nomor…',
                        'isi' => 'Gugatan perbuatan melawan hukum perkara Nomor 82/Pdt.G/2026/PN Spt di Pengadilan Negeri Sampit (Sempung dan kawan-kawan, tanah adat 516,09 Ha; PT Agrinas Palma Nusantara sebagai Tergugat VI) dalam tahap mediasi; Laporan Polisi Nomor LP/B/175/VII/2026 dan LP/B/268/X/2026 di Kepolisian Daerah Kalimantan Tengah.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => '2 laporan polisi/pengaduan (1 sudah ditindaklanjuti, 1 tidak diregister); kerugian tercatat Rp17.076.768.500',
                        'isi' => '2 laporan polisi/pengaduan (1 sudah ditindaklanjuti, 1 tidak diregister); kerugian tercatat Rp17.076.768.500.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Lahan yang dikuasai sepihak 61,68 Ha merupakan lahan kelompok masyarakat',
                        'isi' => 'Lahan yang dikuasai sepihak 61,68 Ha merupakan lahan kelompok masyarakat.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Termasuk objek prioritas pertama penanganan klaim dan pencurian',
                        'isi' => 'Termasuk objek prioritas pertama penanganan klaim dan pencurian.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 711,50 Ha; kategori diklaim masyarakat',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 711,50 Ha; kategori diklaim masyarakat.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Aditunggal Mahajaya',
                'sumber' => 'Luas BA: Buku Pintar halaman 52. Luas kemitraan: Buku Pintar halaman 46. Luas klaim: Buku Pintar halaman 55 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 35–38, 47, 52; Memorandum Divisi Proteksi, lampiran halaman 7.',
                'items' => [
                    [
                        'judul' => 'Status pengelolaan: pengelolaan mandiri oleh PT Surga Graha Nusantara, tetapi belum beroperasi karena luasan lahan inti terlalu kecil (200 m²)',
                        'isi' => 'Status: pengelolaan mandiri oleh PT Surga Graha Nusantara, tetapi belum beroperasi karena luasan lahan inti terlalu kecil (200 m²).',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Lahan yang dikuasai sepihak 72,85 Ha merupakan lahan kelompok masyarakat yang ditanami tanaman selain kelapa sawit; areal tanam lahan inti hanya 0,04 Ha',
                        'isi' => 'Lahan yang dikuasai sepihak 72,85 Ha merupakan lahan kelompok masyarakat yang ditanami tanaman selain kelapa sawit; areal tanam lahan inti hanya 0,04 Ha.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 0,04 Ha; kategori belum cukup informasi',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 0,04 Ha; kategori belum cukup informasi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Bina Sawit Abadi Pratama 1',
                'sumber' => 'Luas BA: Buku Pintar halaman 52. Luas kemitraan: Buku Pintar halaman 46. Luas klaim: Buku Pintar halaman 55 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 47, 52, 55.',
                'items' => [
                    [
                        'judul' => 'Status pengelolaan: pengelolaan mandiri oleh PT Surga Graha Nusantara, tetapi belum beroperasi karena tidak dapat masuk ke lokasi akibat klaim masyarakat dan areal terisolasi parit gajah',
                        'isi' => 'Status: pengelolaan mandiri oleh PT Surga Graha Nusantara, tetapi belum beroperasi karena tidak dapat masuk ke lokasi akibat klaim masyarakat dan areal terisolasi parit gajah.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Posisi 7 Juli 2026 tercatat mitra mundur dari kerja sama',
                        'isi' => 'Posisi 7 Juli 2026 tercatat mitra mundur dari kerja sama.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 36,78 Ha, lahan masyarakat 0,08 Ha; kategori belum cukup informasi',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 36,78 Ha, lahan masyarakat 0,08 Ha; kategori belum cukup informasi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Mitrakarya Agroindo',
                'sumber' => 'Luas BA: Buku Pintar halaman 52. Luas kemitraan: Buku Pintar halaman 46. Luas klaim: Data Klaim Versi 4 (11 November 2026). Tidak tercantum pada data klaim Buku Pintar. Permasalahan: Buku Pintar halaman 35–38, 52; Data Klaim Versi 4; Rekap 66 Objek.',
                'items' => [
                    [
                        'judul' => 'Status pengelolaan: pengelolaan mandiri oleh PT Surga Graha Nusantara',
                        'isi' => 'Status: pengelolaan mandiri oleh PT Surga Graha Nusantara.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Lahan yang dikuasai sepihak 536,61 Ha merupakan lahan kelompok masyarakat; citra satelit mendeteksi kelapa sawit sekitar 477 Ha di areal tersebut',
                        'isi' => 'Lahan yang dikuasai sepihak 536,61 Ha merupakan lahan kelompok masyarakat; citra satelit mendeteksi kelapa sawit sekitar 477 Ha di areal tersebut.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Termasuk objek prioritas kedua penanganan klaim dan pencurian',
                        'isi' => 'Termasuk objek prioritas kedua penanganan klaim dan pencurian.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Tapian Nadenggan',
                'sumber' => 'Luas BA: Buku Pintar halaman 52. Luas kemitraan: Buku Pintar halaman 46. Luas klaim: Buku Pintar halaman 55 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 35–38, 46, 47, 52; Memorandum Divisi Proteksi, lampiran halaman 7; Data Klaim Versi 4; Rekap 66 Objek.',
                'items' => [
                    [
                        'judul' => 'Status pengelolaan: pengelolaan mandiri oleh PT Surga Graha Nusantara, tetapi belum beroperasi karena areal tidak produktif (tahun tanam 1997); tanaman belum menghasilkan tahun kedua seluas 51,04 Ha belum dikelola',
                        'isi' => 'Status: pengelolaan mandiri oleh PT Surga Graha Nusantara, tetapi belum beroperasi karena areal tidak produktif (tahun tanam 1997); tanaman belum menghasilkan tahun kedua seluas 51,04 Ha belum dikelola.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Terjadi pencurian oleh oknum masyarakat',
                        'isi' => 'Terjadi pencurian oleh oknum masyarakat.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Lahan yang dikuasai sepihak 758,04 Ha merupakan lahan kelompok masyarakat; citra satelit mendeteksi kelapa sawit sekitar 474 Ha',
                        'isi' => 'Lahan yang dikuasai sepihak 758,04 Ha merupakan lahan kelompok masyarakat; citra satelit mendeteksi kelapa sawit sekitar 474 Ha.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Termasuk objek prioritas kedua penanganan klaim dan pencurian',
                        'isi' => 'Termasuk objek prioritas kedua penanganan klaim dan pencurian.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 64,91 Ha; kategori belum cukup informasi',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 64,91 Ha; kategori belum cukup informasi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Telaga Sari Persada',
                'sumber' => 'Luas BA: Buku Pintar halaman 52. Luas kemitraan: Buku Pintar halaman 46. Luas klaim: Data Klaim Versi 4 (11 November 2026), berdasarkan berita acara penyerahan. Tidak tercantum pada data klaim Buku Pintar. Permasalahan: Buku Pintar halaman 35–38, 47, 52; Arsip Hubungan Kelembagaan; Data Klaim Versi 4; Rekap 66 Objek.',
                'items' => [
                    [
                        'judul' => 'Status pengelolaan: pengelolaan mandiri oleh CV Namora Agro Tech, tetapi belum beroperasi karena penolakan Kepala Desa dan warga sekitar kebun',
                        'isi' => 'Status: pengelolaan mandiri oleh CV Namora Agro Tech, tetapi belum beroperasi karena penolakan Kepala Desa dan warga sekitar kebun.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'PT Telaga Sari Persada keberatan atas pemasangan patok batas (surat Nomor 019/EXT-TSP/DIR/X/2026)',
                        'isi' => 'PT Telaga Sari Persada keberatan atas pemasangan patok batas (surat Nomor 019/EXT-TSP/DIR/X/2026).',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Seluruh 1.569,28 Ha tercatat sebagai lahan kelompok masyarakat dan dihitung sebagai klaim/okupasi pada data klaim versi 4',
                        'isi' => 'Seluruh 1.569,28 Ha tercatat sebagai lahan kelompok masyarakat dan dihitung sebagai klaim/okupasi pada data klaim versi 4.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Termasuk objek prioritas kedua penanganan klaim dan pencurian',
                        'isi' => 'Termasuk objek prioritas kedua penanganan klaim dan pencurian.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Buana Artha Sejahtera',
                'sumber' => 'Luas BA: Buku Pintar halaman 52. Luas klaim: Buku Pintar halaman 55 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 52, 55; Memorandum Divisi Proteksi, lampiran halaman 7; Data Klaim Versi 4; Rekap 66 Objek.',
                'items' => [
                    [
                        'judul' => 'Belum dikelola; sedang dalam proses agar dapat dikelola',
                        'isi' => 'Belum dikelola; sedang dalam proses agar dapat dikelola.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Seluruh 1.703,00 Ha merupakan lahan yang dikuasai sepihak oleh kelompok masyarakat; ada penolakan masyarakat',
                        'isi' => 'Seluruh 1.703,00 Ha merupakan lahan yang dikuasai sepihak oleh kelompok masyarakat; ada penolakan masyarakat.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Mitra mundur dari kerja sama; citra satelit mendeteksi kelapa sawit sekitar 760 Ha',
                        'isi' => 'Mitra mundur dari kerja sama; citra satelit mendeteksi kelapa sawit sekitar 760 Ha.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Termasuk objek prioritas kedua penanganan klaim dan pencurian',
                        'isi' => 'Termasuk objek prioritas kedua penanganan klaim dan pencurian.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Ciptatani Kumai Sejahtera',
                'sumber' => 'Luas BA: Buku Pintar halaman 52. Luas klaim: Buku Pintar halaman 55 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 52, 55; Memorandum Divisi Proteksi, lampiran halaman 9; Rekap 66 Objek.',
                'items' => [
                    [
                        'judul' => 'Belum dikelola: 792 Ha tidak terawat sejak 2022; lahan yang terawat sekitar 150 Ha dikuasai/dijarah masyarakat; terdapat penambangan emas ilegal',
                        'isi' => 'Belum dikelola: 792 Ha tidak terawat sejak 2022; lahan yang terawat sekitar 150 Ha dikuasai/dijarah masyarakat; terdapat penambangan emas ilegal.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Termasuk objek prioritas kedua penanganan klaim dan pencurian',
                        'isi' => 'Termasuk objek prioritas kedua penanganan klaim dan pencurian.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 941,98 Ha; kategori digarap/dikuasai masyarakat',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 941,98 Ha; kategori digarap/dikuasai masyarakat.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Intrado Jaya Intiga',
                'sumber' => 'Luas BA: Buku Pintar halaman 52. Permasalahan: Buku Pintar halaman 52.',
                'items' => [
                    [
                        'judul' => 'Lahan Tahap 7; belum dikelola dan sedang dalam proses agar dapat dikelola',
                        'isi' => 'Lahan Tahap 7; belum dikelola dan sedang dalam proses agar dapat dikelola.',
                        'status' => 'selesai',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Sarmiento Parakantja Timber',
                'sumber' => 'Luas BA: Buku Pintar halaman 52. Permasalahan: Buku Pintar halaman 52.',
                'items' => [
                    [
                        'judul' => 'Lahan Tahap 7; belum dikelola dan sedang dalam proses agar dapat dikelola',
                        'isi' => 'Lahan Tahap 7; belum dikelola dan sedang dalam proses agar dapat dikelola.',
                        'status' => 'selesai',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Ciptatani Kumai Sejahtera (Thp 7)',
                'sumber' => 'Luas BA: Buku Pintar halaman 52. Permasalahan: Buku Pintar halaman 44, 52; Memorandum Divisi Proteksi, lampiran halaman 29.',
                'items' => [
                    [
                        'judul' => 'Lahan Tahap 7 berupa kewajiban plasma; belum ada berita acara penyerahan dan belum dapat dikelola sampai ada arahan lebih lanjut dari Direksi',
                        'isi' => 'Lahan Tahap 7 berupa kewajiban plasma; belum ada berita acara penyerahan dan belum dapat dikelola sampai ada arahan lebih lanjut dari Direksi.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Tercatat kondisi lahan rusak dan ada penolakan masyarakat',
                        'isi' => 'Tercatat kondisi lahan rusak dan ada penolakan masyarakat.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Mitrakarya Agroindo (Thp 7)',
                'sumber' => 'Luas BA: Buku Pintar halaman 52. Permasalahan: Buku Pintar halaman 44, 52. 22.191,51 14.249,66 6.802,75',
                'items' => [
                    [
                        'judul' => 'Lahan Tahap 7 berupa kewajiban plasma; belum ada berita acara penyerahan dan belum dapat dikelola sampai ada arahan lebih lanjut dari Direksi',
                        'isi' => 'Lahan Tahap 7 berupa kewajiban plasma; belum ada berita acara penyerahan dan belum dapat dikelola sampai ada arahan lebih lanjut dari Direksi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Sarana Titian Permata',
                'sumber' => 'Luas BA: Buku Pintar halaman 53. Luas kemitraan: Buku Pintar halaman 46. Permasalahan: Buku Pintar halaman 53, 67; Memorandum Divisi Proteksi, lampiran halaman 7.',
                'items' => [
                    [
                        'judul' => 'Status pengelolaan: Kerja Sama Operasional dengan PT Infrastruktur Global Investama',
                        'isi' => 'Status: Kerja Sama Operasional dengan PT Infrastruktur Global Investama.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Kebun masih terdampak kebakaran hutan dan lahan per Oktober 2026',
                        'isi' => 'Kebun masih terdampak kebakaran hutan dan lahan per Oktober 2026.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Masalah bersama kebun PT Sarana Titian Permata, PT Rimba Harapan Sakti, dan PT Mustika Sembuluh: jalan rusak sehingga pengiriman ke pabrik kelapa sawit terganggu, kerusakan unit angkut tandan buah segar, sistem panen kurang efektif, dan jarak ke…',
                        'isi' => 'Masalah bersama kebun PT Sarana Titian Permata, PT Rimba Harapan Sakti, dan PT Mustika Sembuluh: jalan rusak sehingga pengiriman ke pabrik kelapa sawit terganggu, kerusakan unit angkut tandan buah segar, sistem panen kurang efektif, dan jarak ke pabrik kelapa sawit sekitar 75 km.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Rimba Harapan Sakti',
                'sumber' => 'Luas BA: Buku Pintar halaman 53. Luas kemitraan: Buku Pintar halaman 46. Permasalahan: Buku Pintar halaman 53, 67.',
                'items' => [
                    [
                        'judul' => 'Status pengelolaan: Kerja Sama Operasional dengan PT Infrastruktur Global Investama',
                        'isi' => 'Status: Kerja Sama Operasional dengan PT Infrastruktur Global Investama.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Masalah bersama kebun PT Sarana Titian Permata, PT Rimba Harapan Sakti, dan PT Mustika Sembuluh: jalan rusak sehingga pengiriman ke pabrik kelapa sawit terganggu, kerusakan unit angkut tandan buah segar, sistem panen kurang efektif, dan jarak ke…',
                        'isi' => 'Masalah bersama kebun PT Sarana Titian Permata, PT Rimba Harapan Sakti, dan PT Mustika Sembuluh: jalan rusak sehingga pengiriman ke pabrik kelapa sawit terganggu, kerusakan unit angkut tandan buah segar, sistem panen kurang efektif, dan jarak ke pabrik kelapa sawit sekitar 75 km.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Mustika Sembuluh',
                'sumber' => 'Luas BA: Buku Pintar halaman 53. Luas kemitraan: Buku Pintar halaman 46. Luas klaim: Bahan Rapat Dewan Komisaris (4 November 2026), slide 15. Buku Pintar halaman 55 (posisi 7 Juli 2026) mencatat 40,00 Ha. Permasalahan: Buku Pintar halaman 53, 55, 67; Memorandum Divisi Proteksi, lampiran halaman 7; Data Klaim Versi 4; Rekap 66 Objek; Arsip Hubungan Kelembagaan; Bahan Rapat Dewan Komisaris, slide 17.',
                'items' => [
                    [
                        'judul' => 'Status pengelolaan: Kerja Sama Operasional dengan PT Infrastruktur Global Investama',
                        'isi' => 'Status: Kerja Sama Operasional dengan PT Infrastruktur Global Investama.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Klaim lahan inti 40,00 Ha (posisi 7 Juli 2026); klaim hak ulayat masyarakat adat Desa Pondok Damar (Saudara Yetro) sekitar 20 Ha di blok S130, S131, dan R118; patok sudah dipasang',
                        'isi' => 'Klaim lahan inti 40,00 Ha (posisi 7 Juli 2026); klaim hak ulayat masyarakat adat Desa Pondok Damar (Saudara Yetro) sekitar 20 Ha di blok S130, S131, dan R118; patok sudah dipasang.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Data lapangan: 25,84 Ha terukur (Yetro dan kawan-kawan); pemasangan patok disertai massa dan pembangunan pondok di blok S131',
                        'isi' => 'Data lapangan: 25,84 Ha terukur (Yetro dan kawan-kawan); pemasangan patok disertai massa dan pembangunan pondok di blok S131.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Pengaduan Nomor 001/DM-5/9OPH/APN/IX/2026; klarifikasi warga Desa Pondok Damar di Kepolisian Resor Seruyan pada 7 Oktober 2026, hasilnya belum dilaporkan',
                        'isi' => 'Pengaduan Nomor 001/DM-5/9OPH/APN/IX/2026; klarifikasi warga Desa Pondok Damar di Kepolisian Resor Seruyan pada 7 Oktober 2026, hasilnya belum dilaporkan.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Masalah bersama kebun PT Sarana Titian Permata, PT Rimba Harapan Sakti, dan PT Mustika Sembuluh: jalan rusak sehingga pengiriman ke pabrik kelapa sawit terganggu, kerusakan unit angkut tandan buah segar, sistem panen kurang efektif, dan jarak ke…',
                        'isi' => 'Masalah bersama kebun PT Sarana Titian Permata, PT Rimba Harapan Sakti, dan PT Mustika Sembuluh: jalan rusak sehingga pengiriman ke pabrik kelapa sawit terganggu, kerusakan unit angkut tandan buah segar, sistem panen kurang efektif, dan jarak ke pabrik kelapa sawit sekitar 75 km.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => '1 laporan polisi/pengaduan (sudah ditindaklanjuti)',
                        'isi' => '1 laporan polisi/pengaduan (sudah ditindaklanjuti).',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Termasuk objek prioritas kedua penanganan klaim dan pencurian',
                        'isi' => 'Termasuk objek prioritas kedua penanganan klaim dan pencurian.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 40,00 Ha; kategori diklaim masyarakat',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 40,00 Ha; kategori diklaim masyarakat.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Rim Capital',
                'sumber' => 'Luas BA: Buku Pintar halaman 53. Luas kemitraan: Buku Pintar halaman 46. Permasalahan: Buku Pintar halaman 53; Memorandum Divisi Proteksi, lampiran halaman 9.',
                'items' => [
                    [
                        'judul' => 'Status pengelolaan: Kerja Sama Operasional dengan PT Indowanarim Harapan Lestari (Goodhope Group)',
                        'isi' => 'Status: Kerja Sama Operasional dengan PT Indowanarim Harapan Lestari (Goodhope Group).',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Rawan kebakaran: areal hutan yang mudah terbakar pada kemarau panjang berada tepat di samping kebun',
                        'isi' => 'Rawan kebakaran: areal hutan yang mudah terbakar pada kemarau panjang berada tepat di samping kebun.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Agro Indomas (Kalteng)',
                'sumber' => 'Luas BA: Buku Pintar halaman 53. Luas kemitraan: Buku Pintar halaman 46. Luas klaim: Bahan Rapat Dewan Komisaris (4 November 2026), slide 15. Tidak tercantum pada data klaim Buku Pintar. Permasalahan: Buku Pintar halaman 53; Memorandum Divisi Proteksi, lampiran halaman 10; Data Klaim Versi 4; Arsip Hubungan Kelembagaan; Rekap 66 Objek.',
                'items' => [
                    [
                        'judul' => 'Status pengelolaan: Kerja Sama Operasional dengan PT Indowanarim Harapan Lestari (Goodhope Group)',
                        'isi' => 'Status: Kerja Sama Operasional dengan PT Indowanarim Harapan Lestari (Goodhope Group).',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Penahanan tandan buah segar oleh sekelompok masyarakat Desa Seibabi yang mengklaim kepemilikan di dalam kebun; sempat terjadi keributan',
                        'isi' => 'Penahanan tandan buah segar oleh sekelompok masyarakat Desa Seibabi yang mengklaim kepemilikan di dalam kebun; sempat terjadi keributan.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Klaim sekitar 15 Ha (sengketa perdata); ada pemberitahuan pengambilalihan objek sengketa Sebabi oleh pemohon kasasi perkara Nomor 5797 K/PDT/2026',
                        'isi' => 'Klaim sekitar 15 Ha (sengketa perdata); ada pemberitahuan pengambilalihan objek sengketa Sebabi oleh pemohon kasasi perkara Nomor 5797 K/PDT/2026.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Termasuk objek prioritas kedua penanganan klaim dan pencurian',
                        'isi' => 'Termasuk objek prioritas kedua penanganan klaim dan pencurian.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Bina Sawit Abadi Pratama Ex. AMP',
                'sumber' => 'Luas BA: Buku Pintar halaman 53. Luas kemitraan: Buku Pintar halaman 46. Luas klaim: Buku Pintar halaman 55 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 47, 53, 55.',
                'items' => [
                    [
                        'judul' => 'Termasuk dalam 40,61* 1,61',
                        'isi' => 'Termasuk dalam 40,61* 1,61',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Status pengelolaan: pengelolaan mandiri oleh PT Surga Graha Nusantara, tetapi belum beroperasi karena tidak dapat masuk ke lokasi akibat klaim masyarakat dan areal terisolasi parit gajah',
                        'isi' => 'Status: pengelolaan mandiri oleh PT Surga Graha Nusantara, tetapi belum beroperasi karena tidak dapat masuk ke lokasi akibat klaim masyarakat dan areal terisolasi parit gajah.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Posisi 7 Juli 2026 tercatat mitra mundur dari kerja sama',
                        'isi' => 'Posisi 7 Juli 2026 tercatat mitra mundur dari kerja sama.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 1,61 Ha; kategori belum cukup informasi',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 1,61 Ha; kategori belum cukup informasi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks Koperasi Tagani Makmur (PT MIK)',
                'sumber' => 'Luas BA: Buku Pintar halaman 53. Luas klaim: Buku Pintar halaman 57 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 53, 57; Memorandum Divisi Proteksi, lampiran halaman 12.',
                'items' => [
                    [
                        'judul' => 'Belum dikelola: lahan kelompok masyarakat 47,72 Ha digarap Koperasi Desa Merah Putih Sembuluh II; proses kerja sama belum ada tindak lanjut sejak 7 April 2026',
                        'isi' => 'Belum dikelola: lahan kelompok masyarakat 47,72 Ha digarap Koperasi Desa Merah Putih Sembuluh II; proses kerja sama belum ada tindak lanjut sejak 7 April 2026.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 47,72 Ha; kategori digarap/dikuasai masyarakat',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 47,72 Ha; kategori digarap/dikuasai masyarakat.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks Koperasi Tanjung Berkah Sekumpul (PT MIK)',
                'sumber' => 'Luas BA: Buku Pintar halaman 53. Luas klaim: Buku Pintar halaman 57 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 53, 57; Memorandum Divisi Proteksi, lampiran halaman 12.',
                'items' => [
                    [
                        'judul' => 'Belum dikelola: lahan kelompok masyarakat 131,77 Ha digarap Koperasi Tanjung Berkah Sekumpul; proses kerja sama dengan Koperasi Desa Merah Putih Tanjung Rangas belum ada tindak lanjut sejak 7 April 2026',
                        'isi' => 'Belum dikelola: lahan kelompok masyarakat 131,77 Ha digarap Koperasi Tanjung Berkah Sekumpul; proses kerja sama dengan Koperasi Desa Merah Putih Tanjung Rangas belum ada tindak lanjut sejak 7 April 2026.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 131,77 Ha; kategori digarap/dikuasai masyarakat',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan masyarakat 131,77 Ha; kategori digarap/dikuasai masyarakat.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Ahmad Saleh Perkasa',
                'sumber' => 'Luas BA: Buku Pintar halaman 53. Luas klaim: Buku Pintar halaman 56 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 53, 56; Memorandum Divisi Proteksi, lampiran halaman 10; Data Klaim Versi 4.',
                'items' => [
                    [
                        'judul' => '[Bagian A (Seruyan)] Belum dikelola; sedang dalam proses agar dapat dikelola',
                        'isi' => 'Belum dikelola; sedang dalam proses agar dapat dikelola.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => '[Bagian A (Seruyan)] Bagian A dari PT Ahmad Saleh Perkasa (wilayah Kabupaten Seruyan). Seluruh areal dalam berita acara tercatat bukan areal tanam, tetapi citra satelit mendeteksi kelapa sawit sekitar 771 Ha yang digarap masyarakat; papan nama Satuan Tugas berada di…',
                        'isi' => 'Bagian A dari PT Ahmad Saleh Perkasa (wilayah Kabupaten Seruyan). Seluruh areal dalam berita acara tercatat bukan areal tanam, tetapi citra satelit mendeteksi kelapa sawit sekitar 771 Ha yang digarap masyarakat; papan nama Satuan Tugas berada di luar areal.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Gawi Bahandep Sawit Mekar',
                'sumber' => 'Luas BA: Buku Pintar halaman 53. Luas klaim: Buku Pintar halaman 57 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 53; Memorandum Divisi Proteksi, lampiran halaman 15.',
                'items' => [
                    [
                        'judul' => 'Belum dikelola; sedang dalam proses agar dapat dikelola',
                        'isi' => 'Belum dikelola; sedang dalam proses agar dapat dikelola.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Areal tanam lahan inti hanya 4,34 Ha; sisanya 47,68 Ha ditanami tanaman selain kelapa sawit',
                        'isi' => 'Areal tanam lahan inti hanya 4,34 Ha; sisanya 47,68 Ha ditanami tanaman selain kelapa sawit.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 4,34 Ha; kategori belum cukup informasi',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 4,34 Ha; kategori belum cukup informasi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Kerry Sawit Indonesia',
                'sumber' => 'Luas BA: Buku Pintar halaman 53. Luas klaim: Buku Pintar halaman 55 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 53, 55; Memorandum Divisi Proteksi, lampiran halaman 7.',
                'items' => [
                    [
                        'judul' => 'Kerja sama (bersamaan dengan PT Infrastruktur Global Investama) batal karena lahan merupakan plasma; lahan plasma 167,25 Ha dan lahan kelompok masyarakat 34,78 Ha dikelola perusahaan lama dan koperasi',
                        'isi' => 'Kerja sama (bersamaan dengan PT Infrastruktur Global Investama) batal karena lahan merupakan plasma; lahan plasma 167,25 Ha dan lahan kelompok masyarakat 34,78 Ha dikelola perusahaan lama dan koperasi.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): plasma 167,25 Ha, lahan masyarakat 34,78 Ha; kategori digarap/dikuasai masyarakat',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): plasma 167,25 Ha, lahan masyarakat 34,78 Ha; kategori digarap/dikuasai masyarakat.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Mega Ika Khansa',
                'sumber' => 'Luas BA: Buku Pintar halaman 53. Luas klaim: Buku Pintar halaman 56 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 53, 56; Memorandum Divisi Proteksi, lampiran halaman 10.',
                'items' => [
                    [
                        'judul' => 'Belum dikelola: lahan digarap Koperasi Desa Merah Putih Telaga Pulang; proses kerja sama dengan Koperasi Desa Merah Putih Telaga Pulang dan Koperasi Tani Dwi Kerta Raharja belum ada tindak lanjut sejak April 2026',
                        'isi' => 'Belum dikelola: lahan digarap Koperasi Desa Merah Putih Telaga Pulang; proses kerja sama dengan Koperasi Desa Merah Putih Telaga Pulang dan Koperasi Tani Dwi Kerta Raharja belum ada tindak lanjut sejak April 2026.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Areal tanam lahan inti hanya 24,00 Ha; sisanya 2.516,30 Ha bukan areal tanam',
                        'isi' => 'Areal tanam lahan inti hanya 24,00 Ha; sisanya 2.516,30 Ha bukan areal tanam.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 24,00 Ha; kategori digarap/dikuasai masyarakat',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 24,00 Ha; kategori digarap/dikuasai masyarakat.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Sawitmas Nugraha Perdana',
                'sumber' => 'Luas BA: Buku Pintar halaman 53. Luas klaim: Buku Pintar halaman 57 (posisi 7 Juli 2026). Permasalahan: Buku Pintar halaman 53, 57; Memorandum Divisi Proteksi, lampiran halaman 15.',
                'items' => [
                    [
                        'judul' => 'Belum dikelola: proses kerja sama dengan PT DMA (surat minat kerja sama tanggal 14 November 2025) belum ada tindak lanjut',
                        'isi' => 'Belum dikelola: proses kerja sama dengan PT DMA (surat minat kerja sama tanggal 14 November 2025) belum ada tindak lanjut.',
                        'status' => 'open',
                    ],
                    [
                        'judul' => 'Areal tanam lahan inti 1,72 Ha',
                        'isi' => 'Areal tanam lahan inti 1,72 Ha.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 1,72 Ha; kategori belum cukup informasi',
                        'isi' => 'Rincian data klaim/okupasi Buku Pintar (posisi 7 Juli 2026): lahan inti 1,72 Ha; kategori belum cukup informasi.',
                        'status' => 'open',
                    ],
                ],
            ],
            [
                'kebun' => 'eks PT Solonok Ladang Mas',
                'sumber' => 'Luas BA: Buku Pintar halaman 53. Permasalahan: Buku Pintar halaman 53; Memorandum Divisi Proteksi, lampiran halaman 10. 17.177,35 3.730,66 563,50 127.778,12 46.936,49 25.096,45 II. REKAPITULASI PER DISTRIK Jumlah Kebun Luas BA (Ha) Di antaranya belum memiliki berita acara (Ha) Luas Kemitraan (Ha) Update Luas Klaim (Ha) Distrik 1 22 22.045,02 3.209,25 (2 kebun) 10.559,70 6.088,19 Distrik 2 16 29.476,37 8.044,61 (6 kebun) 12.291,36 5.749,16 Distrik 3 23 36.887,87 9.554,71 (5 kebun) 6.105,11 5.892,85 Distrik 4 13 22.191,51 3.175,55 (2 kebun) 14.249,66 6.802,75 Distrik 5 14 17.177,35 – 3.730,66 563,50 TOTAL 88 127.778,12 23.984,12 (15 kebun) 46.936,49 25.096,45',
                'items' => [
                    [
                        'judul' => 'Belum dikelola; sedang dalam proses agar dapat dikelola',
                        'isi' => 'Belum dikelola; sedang dalam proses agar dapat dikelola.',
                        'status' => 'selesai',
                    ],
                    [
                        'judul' => 'Tidak ada areal tanam kelapa sawit; 145,24 Ha ditanami tanaman selain kelapa sawit',
                        'isi' => 'Tidak ada areal tanam kelapa sawit; 145,24 Ha ditanami tanaman selain kelapa sawit.',
                        'status' => 'selesai',
                    ],
                ],
            ],
        ];
    }
}
