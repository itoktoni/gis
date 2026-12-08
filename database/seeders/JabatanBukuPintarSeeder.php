<?php

namespace Database\Seeders;

use App\Models\Jabatan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seed jabatan + hirarki dari Buku Pintar Reg IX Kalteng 2 (posisi 16 Nov 2026):
 * - Bagan STRUKTUR ORGANISASI REGIONAL OFFICE (CRO → RH/Head → Ka.Bag → Staf)
 * - Bagan STRUKTUR ORGANISASI DISTRIK (DM 1–5 → Ka.Bag Distrik per distrik)
 * - Bagan STRUKTUR ORGANISASI UNIT KEBUN (Manager Unit Kebun → Asisten)
 * Grade BOD-1/2/3 disimpan di jabatan_keterangan (kolom "Level" di Buku Pintar).
 *
 * Asumsi yang didokumentasikan (sumber ambigu di PDF):
 * - DM3 = Yusman; DM5 = Brigjen Purn. Hindro Martono (Plh, kolom Ka.Bag Teknik D5
 *   jadi vacant) — sesuai bagan unit kebun.
 * - Ka.Bag regional diindukkan ke RH sesuai bidangnya.
 * - Asisten unit kebun tanpa MUK jelas dikumpulkan di node generik *-KEBUN.
 *
 * Idempoten: jabatan dicocokkan via kode; user dicocokkan via email.
 * Tidak mengubah password/role yang sudah ada.
 */
class JabatanBukuPintarSeeder extends Seeder
{
    public function run(): void
    {
        $ids = [];
        foreach ($this->positions() as $p) {
            [$kode, $nama, $parentKode, $grade, $urutan] = $p;
            $j = Jabatan::firstOrNew(['jabatan_kode' => $kode]);
            $j->jabatan_nama = $nama;
            $j->jabatan_id_parent = $parentKode ? ($ids[$parentKode] ?? null) : null;
            $j->jabatan_urutan = $urutan;
            $j->jabatan_keterangan = $grade;
            $j->save();
            $ids[$kode] = $j->jabatan_id;
        }

        foreach ($this->assignments() as [$email, $kode]) {
            $user = User::where('email', $email)->first()
                ?? User::whereRaw('LOWER(email) = ?', [strtolower($email)])->first();
            if (! $user || ! isset($ids[$kode])) {
                $this->command->warn("Lewati: {$email} → {$kode}");

                continue;
            }
            $user->user_id_jabatan = $ids[$kode];
            // Backfill tanggal masuk dari TMT Buku Pintar (tersimpan di verified_at oleh migrasi seed).
            if (empty($user->tanggal_masuk) && ! empty($user->verified_at)) {
                $user->tanggal_masuk = $user->verified_at->toDateString();
            }
            $user->save();
        }
    }

    /** [kode, nama, parentKode|null, grade BOD, urutan] — orang tua selalu didefinisikan dulu. */
    private function positions(): array
    {
        $pos = [
            ['CRO', 'Chief Region Officer', null, 'BOD-1', 0],
            ['RHO', 'Regional Head Operation', 'CRO', 'BOD-1', 1],
            ['RHHK', 'Regional Head Hubungan Kelembagaan', 'CRO', 'BOD-1', 2],
            ['HBS', 'Head of Business Support', 'CRO', 'BOD-1', 3],
            // Ka.Bag Region di bawah RH sesuai bidangnya.
            ['KBR-TAN', 'Ka.Bag. Region Tanaman', 'RHO', 'BOD-2', 6],
            ['KBR-TRAKSI', 'Ka.Bag. Region Traksi', 'RHO', 'BOD-2', 7],
            ['KBR-KSO', 'Ka. Bag. Region Kinerja KSO', 'RHO', 'BOD-2', 8],
            ['KBR-PABRIK', 'Ka.Bag. Region Pabrik', 'RHO', 'BOD-2', 9],
            ['KBR-HK', 'Ka.Bag. Region Hubungan Kelembagaan', 'RHHK', 'BOD-2', 1],
            ['KBR-PAM', 'Ka.Bag. Region Keamanan', 'RHHK', 'BOD-2', 2],
            ['KBR-SDM', 'Ka.Bag. Region SDM', 'HBS', 'BOD-2', 1],
            ['KBR-KEU', 'Ka.Bag. Region Keuangan', 'HBS', 'BOD-2', 2],
            ['KBR-PENG', 'Ka.Bag. Region Pengadaan', 'HBS', 'BOD-2', 3],
            ['KBR-MITRA', 'Ka.Bag. Region Kemitraan Bisnis', 'HBS', 'BOD-2', 4],
            ['KBR-HUKUM', 'Ka.Bag. Region Hukum', 'HBS', 'BOD-2', 5],
            // Staf regional.
            ['SRT-TAN', 'Staf Region Tanaman', 'KBR-TAN', 'BOD-3', 1],
            ['SIT-IT', 'Staf Senior Region Infrastruktur IT', 'KBR-TAN', 'BOD-3', 2],
            ['AST-TAN-RO', 'Asisten Tanaman Regional Office', 'KBR-TAN', 'BOD-3', 3],
            ['SSRT-TRAKSI', 'Staf Senior Region Traksi', 'KBR-TRAKSI', 'BOD-3', 1],
            ['SRK-KSO', 'Staf Region Kinerja KSO', 'KBR-KSO', 'BOD-3', 1],
            ['SMK-KSO-RO', 'Staf Monitoring Tanaman KSO', 'KBR-KSO', 'BOD-3', 2],
            ['SSRH-HK', 'Staf Senior Region Hubungan Kelembagaan', 'KBR-HK', 'BOD-3', 1],
            ['SSRK-PAM', 'Staf Senior Region Keamanan', 'KBR-PAM', 'BOD-3', 1],
            ['SRS-SDM', 'Staf Region SDM & HI', 'KBR-SDM', 'BOD-3', 1],
            ['ASDM-RO', 'Asisten SDM & Umum Regional Office', 'KBR-SDM', 'BOD-3', 2],
            ['SSRK-KEU', 'Staf Senior Region Keuangan', 'KBR-KEU', 'BOD-3', 1],
            ['SRK-KEU', 'Staf Region Keuangan', 'KBR-KEU', 'BOD-3', 2],
            ['SSRP-PENG', 'Staf Senior Region Pengadaan', 'KBR-PENG', 'BOD-3', 1],
            ['SRP-PENG', 'Staf Region Pengadaan', 'KBR-PENG', 'BOD-3', 2],
            ['PLH-PENG', 'Plh. Staf Region Pengadaan', 'KBR-PENG', 'BOD-3', 3],
            ['SRT-MITRA', 'Staf Region Kemitraan Bisnis', 'KBR-MITRA', 'BOD-3', 1],
            ['SSRT-MITRA', 'Staf Senior Kemitraan Bisnis', 'KBR-MITRA', 'BOD-3', 2],
            ['SRH-HUKUM', 'Staf Region Hukum', 'KBR-HUKUM', 'BOD-3', 1],
            ['SSR-LESTARI', 'Staf Senior Region Keberlanjutan', 'HBS', 'BOD-3', 6],
            // Distrik Manager.
            ['DM-D1', 'Distrik Manager 1', 'RHO', 'BOD-1', 1],
            ['DM-D2', 'Distrik Manager 2', 'RHO', 'BOD-1', 2],
            ['DM-D3', 'Distrik Manager 3', 'RHO', 'BOD-1', 3],
            ['DM-D4', 'Distrik Manager 4', 'RHO', 'BOD-1', 4],
            ['DM-D5', 'Distrik Manager 5', 'RHO', 'BOD-1', 5],
        ];

        // Ka.Bag Distrik per distrik (bagan distrik: Pengolahan, Teknik & Mekanisasi,
        // Tanaman, HK & Keamanan, Kinerja KSO) + staf monitoring yang terisi.
        $kabag = [
            'OLAH' => 'Ka.Bag. Distrik Pengolahan',
            'TEK' => 'Ka.Bag. Distrik Teknik & Mekanisasi',
            'TAN' => 'Ka.Bag. Distrik Tanaman',
            'HK' => 'Ka.Bag. Distrik HK & Keamanan',
            'KSO' => 'Ka.Bag. Distrik Kinerja KSO',
        ];
        $u = 1;
        foreach ([1, 2, 3, 4, 5] as $d) {
            foreach ($kabag as $suffix => $nama) {
                $pos[] = ["KBD{$d}-{$suffix}", "{$nama} (D{$d})", "DM-D{$d}", 'BOD-2', $u++];
            }
        }
        $pos[] = ['SMT-D1', 'Staf Monitoring Tanaman (D1)', 'KBD1-TAN', 'BOD-3', 1];
        $pos[] = ['SMT-KSO-D1', 'Staf Monitoring Tanaman KSO (D1)', 'KBD1-KSO', 'BOD-3', 1];

        // Manager Unit Kebun + asisten per unit.
        $pos = array_merge($pos, [
            ['MUK-AKPL', 'Manager Unit Kebun AKPL', 'RHO', 'BOD-1', 10],
            ['MUK-MCHSPW', 'Manager Unit Kebun MCH & SPW', 'RHO', 'BOD-1', 11],
            ['MUK-SRUAI', 'Manager Unit Kebun SR & UAI', 'RHO', 'BOD-1', 12],
            ['MUK-KMS', 'Manager Unit Kebun KMS', 'RHO', 'BOD-1', 13],
            ['ASDM-AKPL', 'Asisten SDM & Umum AKPL', 'MUK-AKPL', 'BOD-3', 1],
            ['AKAM-AKPL', 'Asisten Keamanan & Humas AKPL', 'MUK-AKPL', 'BOD-3', 2],
            ['AST-AKPL', 'Asisten Tanaman AKPL', 'MUK-AKPL', 'BOD-3', 3],
            ['ASDM-MCHSPW', 'Asisten SDM & Umum MCH & SPW', 'MUK-MCHSPW', 'BOD-3', 1],
            ['AST-MCHSPW', 'Asisten Tanaman MCH & SPW', 'MUK-MCHSPW', 'BOD-3', 2],
            ['ASR-MCHSPW', 'Asisten Senior Tanaman MCH & SPW', 'MUK-MCHSPW', 'BOD-3', 3],
            ['AST-SRUAI', 'Asisten Tanaman SR & UAI', 'MUK-SRUAI', 'BOD-3', 1],
            ['AST-KMS', 'Asisten Tanaman KMS', 'MUK-KMS', 'BOD-3', 1],
            // Generik unit kebun (lokasi tidak menunjuk MUK spesifik).
            ['AST-KEBUN', 'Asisten Tanaman Unit Kebun', 'RHO', 'BOD-3', 14],
            ['ASR-KEBUN', 'Asisten Senior Tanaman Unit Kebun', 'RHO', 'BOD-3', 15],
            ['AKU-KEBUN', 'Asisten Keuangan Unit Kebun', 'RHO', 'BOD-3', 16],
        ]);

        return $pos;
    }

    /** [email user, kode jabatan]. */
    private function assignments(): array
    {
        return [
            ['darmansyah.siregar@agrinaspalma.id', 'CRO'],
            ['dhani.hasibuan@agrinaspalma.id', 'RHO'],
            ['bgiarto820@gmail.com', 'RHHK'],
            ['parlindungan.lubis@agrinaspalma.id', 'HBS'],
            ['djoeckoe@gmail.com', 'KBR-TAN'],
            ['nadwing@gmail.com', 'KBR-TRAKSI'],
            ['m.taufik.21101967@gmail.com', 'KBR-KSO'],
            ['tripriyanto64@yahoo.co.id', 'KBR-HK'],
            ['gatotsarwanatm@gmail.com', 'KBR-PAM'],
            ['fakhrurrozyparlindungan@gmail.com', 'KBR-SDM'],
            ['ariefmnj@gmail.com', 'KBR-KEU'],
            ['syahlul.harahap@gmail.com', 'KBR-PENG'],
            ['charlessitompul38@gmail.com', 'KBR-MITRA'],
            ['muhammadyusup23smi@gmail.com', 'SRT-TAN'],
            ['rekly.fernandy@gmail.com', 'SRT-TAN'],
            ['linggamario14@gmail.com', 'SRT-TAN'],
            ['sultanyonanda3@gmail.com', 'SRT-TAN'],
            ['itok.toni@gmail.com', 'SIT-IT'],
            ['aydonovilaputra01@gmail.com', 'AST-TAN-RO'],
            ['chairulamrilubis69@gmail.com', 'SSRT-TRAKSI'],
            ['raihanfattahillah27@gmail.com', 'SRK-KSO'],
            ['marwazihsb93@gmail.com', 'SRK-KSO'],
            ['agushariadipinem1708@gmail.com', 'SMK-KSO-RO'],
            ['robertushp@gmail.com', 'SSRH-HK'],
            ['subuhslubis@gmail.com', 'SSRH-HK'],
            ['zikrizega@gmail.com', 'SSRK-PAM'],
            ['zuhrimaulana69@gmail.com', 'SRS-SDM'],
            ['ititailah9@gmail.com', 'ASDM-RO'],
            ['pratamasandy05@gmail.com', 'SSRK-KEU'],
            ['savaira030@gmail.com', 'SRK-KEU'],
            ['cahyokuncoro37@gmail.com', 'SRK-KEU'],
            ['muhammadsiddiq1616@gmail.com', 'SRK-KEU'],
            ['azikiakarunia978@gmail.com', 'SSRP-PENG'],
            ['ardhinoor01@gmail.com', 'SRP-PENG'],
            ['nuncyrahman669@gmail.com', 'PLH-PENG'],
            ['rafifanielfan05@gmail.com', 'SRT-MITRA'],
            ['rizkyyanuar355@gmail.com', 'SSRT-MITRA'],
            ['rsuhendra261@gmail.com', 'SSR-LESTARI'],
            // Distrik Manager.
            ['prianto67an@gmail.com', 'DM-D1'],
            ['yogiarta82@gmail.com', 'DM-D2'],
            ['yusman20091968@gmail.com', 'DM-D3'],
            ['sugiartosp341@gmail.com', 'DM-D4'],
            ['hindromartono@gmail.com', 'DM-D5'],
            // Ka.Bag Distrik Teknik & Mekanisasi.
            ['dannikoswara1@gmail.com', 'KBD1-TEK'],
            ['sujonosarpinkav@gmail.com', 'KBD2-TEK'],
            ['said1968nizam@gmail.com', 'KBD3-TEK'],
            ['taufiq.dalimunthe@gmail.com', 'KBD4-TEK'],
            // Ka.Bag Distrik Kinerja KSO.
            ['hamdimusbar27@gmail.com', 'KBD1-KSO'],
            ['jajar95titi@gmail.com', 'KBD3-KSO'],
            ['elfrida.manurung@agrinaspalma.id', 'KBD4-KSO'],
            ['toto.iswanto0702@gmail.com', 'SMT-KSO-D1'],
            // Ka.Bag Distrik HK & Keamanan.
            ['rahmathasan130596@gmail.com', 'KBD2-HK'],
            ['edikusnadi2510@gmail.com', 'KBD4-HK'],
            ['erwinromelsimanjuntak15@gmail.com', 'KBD5-HK'],
            // Ka.Bag Distrik Tanaman.
            ['herupurnomo248@gmail.com', 'KBD1-TAN'],
            ['sarahpdd02@gmail.com', 'SMT-D1'],
            // Manager Unit Kebun.
            ['juatku2015@gmail.com', 'MUK-AKPL'],
            ['tantulartiton@gmail.com', 'MUK-MCHSPW'],
            ['ramadhani1729.rd@gmail.com', 'MUK-SRUAI'],
            ['syaifuddinzuhri1961@gmail.com', 'MUK-KMS'],
            ['supriyantasitepu59@gmail.com', 'ASDM-AKPL'],
            ['Rubangibisri@gmail.com', 'AKAM-AKPL'],
            ['alfinakbar260499@gmail.com', 'AST-AKPL'],
            ['paskahbima44@gmail.com', 'AST-AKPL'],
            ['devrisaputra1405@gmail.com', 'AST-AKPL'],
            ['ridwan.adiwicaksana8@gmail.com', 'AST-AKPL'],
            ['azmihindriadi@gmail.com', 'ASDM-MCHSPW'],
            ['abdijutawanpanjaitan@gmail.com', 'AST-MCHSPW'],
            ['samharnasution@gmail.com', 'AST-MCHSPW'],
            ['harituasitinjak@gmail.com', 'AST-MCHSPW'],
            ['bputriadiva@gmail.com', 'ASR-MCHSPW'],
            ['taufiqhasyimi04@gmail.com', 'AST-SRUAI'],
            ['nopriandi2018@gmail.com', 'AST-SRUAI'],
            ['buttertost5@gmail.com', 'AST-SRUAI'],
            ['manalu.pro@gmail.com', 'AST-KMS'],
            ['adlirifqialka@gmail.com', 'AST-KMS'],
            ['iqbalibnupratama@gmail.com', 'AST-KMS'],
            // Generik unit kebun.
            ['edytumanggor37@gmail.com', 'AST-KEBUN'],
            ['bachrululum180895@gmail.com', 'AST-KEBUN'],
            ['abdurrafi484@gmail.com', 'AST-KEBUN'],
            ['bastiansandi94@gmail.com', 'AST-KEBUN'],
            ['jonatansiregar56@gmail.com', 'AST-KEBUN'],
            ['riansyahoke2@gmail.com', 'AST-KEBUN'],
            ['faisaltobing9596@gmail.com', 'AST-KEBUN'],
            ['piratehabib4@gmail.com', 'AST-KEBUN'],
            ['yogiajipratama422@gmail.com', 'AST-KEBUN'],
            ['naiposposbachtiar@gmail.com', 'AST-KEBUN'],
            ['mhdican1997@gmail.com', 'ASR-KEBUN'],
            ['wahyufadhillah00@gmail.com', 'AKU-KEBUN'],
            ['danilarif65@gmail.com', 'AKU-KEBUN'],
        ];
    }
}
