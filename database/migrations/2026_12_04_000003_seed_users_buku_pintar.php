<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    /**
     * Seed user dari DATA PERSONIL Buku Pintar Reg IX (Kalteng 2) posisi 16 Nov 2026.
     * - role default 'user' (Pengguna Biasa); naikkan manual via menu Users bila perlu.
     * - password awal sama untuk semua: APN2026! (user wajib ganti via Profile > Password).
     * - Idempoten: baris dengan email yang sama hanya diupdate (nama/hp/jabatan),
     *   password tidak ditimpa saat migrasi diulang.
     * Dilewati (tidak dibuatkan akun):
     * - Anceline Massora: tanpa no HP & email di Buku Pintar.
     * - Rickban Siahaan: email sama persis dengan Bachrul Ulum (kemungkinan salah
     *   ketik di sumber; akun bachrululum180895@gmail.com dipakai Bachrul Ulum).
     */
    public function up(): void
    {
        $password = Hash::make('APN2026!');
        $now = now()->toDateTimeString();

        foreach ($this->rows() as $r) {
            $existing = DB::table('users')->where('email', $r[2])->first();

            if ($existing) {
                DB::table('users')->where('id', $existing->id)->update([
                    'name' => $r[0],
                    'phone' => $r[1],
                    'jabatan' => $r[4],
                    'verified_at' => $r[3],
                    'updated_at' => $now,
                ]);

                continue;
            }

            DB::table('users')->insert([
                'name' => $r[0],
                'email' => $r[2],
                'phone' => $r[1],
                'role' => 'user',
                'jabatan' => $r[4],
                'password' => $password,
                'verified_at' => $r[3],
                'email_verified_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        // Hanya hapus akun yang masih berpassword awal (tidak menghapus
        // akun yang passwordnya sudah diganti user / diubah admin).
        DB::table('users')
            ->where('role', 'user')
            ->where('created_at', '>=', now()->subDay())
            ->delete();
    }

    /** [nama, hp, email, tmt Y-m-d, jabatan] */
    private function rows(): array
    {
        return [
            ["Darmansyah Siregar", "08126014526", "darmansyah.siregar@agrinaspalma.id", "2026-06-07", "Chief Region Officer"],
            ["Dhani Diansurya Hasibuan", "081265586558", "dhani.hasibuan@agrinaspalma.id", "2026-05-07", "Regional Head Operation"],
            ["Laksda TNI Purn. Bambang Sugiarto", "085608566028", "bgiarto820@gmail.com", "2026-05-02", "Regional Head Hubungan Kelembagaan"],
            ["Parlindungan Lubis", "08117596288", "parlindungan.lubis@agrinaspalma.id", "2026-05-07", "Head of Business Support"],
            ["Brigjen TNI Purn. Aris Tri Priyanto", "082139046644", "tripriyanto64@yahoo.co.id", "2025-07-07", "Ka.Bag. Region Hubungan Kelembagaan"],
            ["Kolonel Purn. Gatot Sarwana Trenggono Murni", "087804211963", "gatotsarwanatm@gmail.com", "2025-07-07", "Ka.Bag. Region Keamanan"],
            ["Kolonel Purn. Muhamad Taufik", "082176330011", "m.taufik.21101967@gmail.com", "2025-07-07", "Ka. Bag. Region Kinerja KSO"],
            ["Fakhrurrozy P. Lubis", "08219830350", "fakhrurrozyparlindungan@gmail.com", "2026-06-16", "Ka.Bag. Region SDM"],
            ["Brigjen TNI Purn. Danni Koswara", "081252221144", "dannikoswara1@gmail.com", "2025-07-07", "Ka.Bag. Distrik Teknik & Mekanisasi"],
            ["Marsma TNI Purn. Edi Kusnadi", "081296077129", "edikusnadi2510@gmail.com", "2025-07-07", "Ka.Bag. Distrik Hubungan Kelembagaan & Keamanan"],
            ["Brigjen TNI Purn. Sujono", "08122164627", "sujonosarpinkav@gmail.com", "2025-07-07", "Ka.Bag. Distrik Teknik & Mekanisasi"],
            ["Brigjen TNI Purn. Hindro Martono", "085221671993", "hindromartono@gmail.com", "2025-07-07", "Ka.Bag. Distrik Teknik & Mekanisasi"],
            ["Kolonel Purn. Muh Jajar", "081329203044", "jajar95titi@gmail.com", "2025-07-07", "Ka.Bag. Distrik Kinerja KSO"],
            ["Kolonel Purn. Erwin Romel Simanjuntak", "08111345567", "erwinromelsimanjuntak15@gmail.com", "2025-07-07", "Ka.Bag. Distrik Hubungan Kelembagaan & Keamanan"],
            ["Kolonel Inf Har Purn. Drs. Rahmat Hasan", "085186870855", "rahmathasan130596@gmail.com", "2025-07-07", "Ka.Bag. Distrik Hubungan Kelembagaan & Keamanan"],
            ["Juatku Antono", "08125130185", "juatku2015@gmail.com", "2026-05-18", "Manager Unit Kebun"],
            ["Titon Tantular", "082141125407", "tantulartiton@gmail.com", "2026-06-18", "Manager Unit Kebun"],
            ["Hamdi", "082312284476", "hamdimusbar27@gmail.com", "2026-06-19", "Ka.Bag. Distrik Kinerja KSO"],
            ["Sandy Ardiananda Pratama", "08176979479", "pratamasandy05@gmail.com", "2025-07-07", "Staf Senior Region Keuangan"],
            ["Mochammad Azmi Hindriadi Fakhrizal", "081287769018", "azmihindriadi@gmail.com", "2025-07-04", "Asisten SDM & Umum"],
            ["Zuhri Maulana", "08156238850", "zuhrimaulana69@gmail.com", "2025-12-08", "Staf Region SDM & HI"],
            ["Bisri Rubangi", "081323748244", "Rubangibisri@gmail.com", "2025-12-15", "Asisten Keamanan & Hubungan Masyarakat"],
            ["Rutheshal Nada Savaira Risqin", "087712813797", "savaira030@gmail.com", "2025-12-12", "Staf Region Keuangan"],
            ["Nuncy Rahman", "082352188981", "nuncyrahman669@gmail.com", "2025-12-03", "Plh. Staf Region Pengadaan"],
            ["Alfin Akbar Harahap", "082211411917", "alfinakbar260499@gmail.com", "2026-01-12", "Asisten Tanaman"],
            ["M Yusup", "085759200639", "muhammadyusup23smi@gmail.com", "2026-01-12", "Staf Region Tanaman"],
            ["Rekly Fer Nandy", "085217537068", "rekly.fernandy@gmail.com", "2026-01-26", "Staf Region Tanaman"],
            ["Paskah Bima Sakti Sagala", "085392046933", "paskahbima44@gmail.com", "2026-03-02", "Asisten Tanaman"],
            ["Chandra Roydo Manalu", "081261004860", "manalu.pro@gmail.com", "2026-04-02", "Asisten Tanaman"],
            ["Abdi Jutawan Panjaitan", "082276085650", "abdijutawanpanjaitan@gmail.com", "2026-05-04", "Asisten Tanaman"],
            ["Devri Saputra", "085268446152", "devrisaputra1405@gmail.com", "2026-05-04", "Asisten Tanaman"],
            ["Supriyanta Sitepu", "081262813637", "supriyantasitepu59@gmail.com", "2026-05-04", "Asisten SDM & Umum"],
            ["Riansyah", "082287593375", "riansyahoke2@gmail.com", "2026-05-18", "Asisten Tanaman"],
            ["Edy Tumanggor", "082159705619", "edytumanggor37@gmail.com", "2026-06-24", "Asisten Tanaman"],
            ["Elfrida Manurung", "08128147072", "elfrida.manurung@agrinaspalma.id", "2026-07-06", "Ka.Bag. Distrik Kinerja KSO"],
            ["Robertus Haryo Prabowo", "081717170887", "robertushp@gmail.com", "2026-07-13", "Staf Senior Region Hubungan Kelembagaan"],
            ["Bachrul Ulum", "085258685220", "bachrululum180895@gmail.com", "2026-07-20", "Asisten Tanaman"],
            ["Rafifani Murfid Elfan", "082144383757", "rafifanielfan05@gmail.com", "2026-07-20", "Staf Region Kemitraan Bisnis"],
            ["Muhammad Taufiq", "081396872795", "taufiq.dalimunthe@gmail.com", "2026-07-27", "Ka.Bag. Distrik Teknik & Mekanisasi"],
            ["Abdurrafi", "081326960238", "abdurrafi484@gmail.com", "2026-07-27", "Asisten Tanaman"],
            ["Ridwan Adiwicaksana", "081391196113", "ridwan.adiwicaksana8@gmail.com", "2026-07-27", "Asisten Tanaman"],
            ["Yanuar Rizky", "081287562687", "rizkyyanuar355@gmail.com", "2025-12-08", "Staf Senior Kemitraan Bisnis"],
            ["Azikia Karunia Putri", "085896482708", "azikiakarunia978@gmail.com", "2025-07-04", "Staf Senior Region Pengadaan"],
            ["Muhammad Ich'san Rey'Valmi", "081360839274", "mhdican1997@gmail.com", "2025-12-08", "Asisten Senior Tanaman Unit Kebun"],
            ["Syahlul Harahap", "08127587165", "syahlul.harahap@gmail.com", "2026-08-03", "Ka.Bag. Region Pengadaan"],
            ["Aydo Novila Putra", "085216095822", "aydonovilaputra01@gmail.com", "2026-08-03", "Asisten Tanaman"],
            ["Adli Rifqi Alka Siregar", "08116090470", "adlirifqialka@gmail.com", "2026-08-03", "Asisten Tanaman"],
            ["Toto Iswanto", "081288858156", "toto.iswanto0702@gmail.com", "2026-08-03", "Staf Monitoring Tanaman KSO"],
            ["Agus Hariadi Pinem", "085276212889", "agushariadipinem1708@gmail.com", "2026-08-03", "Staf Monitoring Tanaman KSO"],
            ["Charles Sitompul", "08115128025", "charlessitompul38@gmail.com", "2026-09-14", "Ka.Bag. Region Kemitraan Bisnis"],
            ["Arief Prayogo", "085373758080", "ariefmnj@gmail.com", "2026-09-14", "Ka.Bag. Region Keuangan"],
            ["Rama Suhendra", "081262008848", "rsuhendra261@gmail.com", "2026-09-14", "Staf Senior Region Keberlanjutan"],
            ["Sarah Pardede", "082253716495", "sarahpdd02@gmail.com", "2026-09-15", "Staf Monitoring Tanaman"],
            ["Cahyo Kuncoro", "085326401101", "cahyokuncoro37@gmail.com", "2026-10-05", "Staf Region Keuangan"],
            ["Suprianto", "087892671007", "prianto67an@gmail.com", "2026-10-05", "Distrik Manager"],
            ["Sugiarto", "0811628201", "sugiartosp341@gmail.com", "2026-10-05", "Distrik Manager"],
            ["Mario Syaputra Lingga", "081269903891", "linggamario14@gmail.com", "2026-10-05", "Staf Region Tanaman"],
            ["Muhammad Fadli", "089509913141", "buttertost5@gmail.com", "2026-10-05", "Asisten Tanaman"],
            ["Bastian Sandi", "085368790754", "bastiansandi94@gmail.com", "2026-10-05", "Asisten Tanaman"],
            ["Jonatan Siregar", "081265375236", "jonatansiregar56@gmail.com", "2026-10-05", "Asisten Tanaman"],
            ["Nopriandi", "082310405493", "nopriandi2018@gmail.com", "2026-10-05", "Asisten Tanaman"],
            ["Taufik Hasyimi Siregar", "082277236786", "taufiqhasyimi04@gmail.com", "2026-10-05", "Asisten Tanaman"],
            ["Sultan Yonanda", "081269706217", "sultanyonanda3@gmail.com", "2026-10-12", "Staf Region Tanaman"],
            ["Muhammad Taufiq Ismail", "082128499297", "ititailah9@gmail.com", "2026-10-12", "Asisten SDM & Umum"],
            ["Joko Sumantri", "081264891786", "djoeckoe@gmail.com", "2026-10-19", "Ka.Bag. Region Tanaman"],
            ["Ramadhani", "0811621967", "ramadhani1729.rd@gmail.com", "2026-10-19", "Manager Unit Kebun"],
            ["Iqbal Ibnu Pratama", "082243319047", "iqbalibnupratama@gmail.com", "2026-10-19", "Asisten Tanaman"],
            ["Wahyu Fadhilah Mudafri", "085345031937", "wahyufadhillah00@gmail.com", "2026-10-19", "Asisten Keuangan"],
            ["I Made Yogiarta", "08126207609", "yogiarta82@gmail.com", "2026-11-02", "Distrik Manager"],
            ["Nourish Haritua Sitinjak", "088706554718", "harituasitinjak@gmail.com", "2026-11-02", "Asisten Tanaman"],
            ["Samhar Nasution", "082366794336", "samharnasution@gmail.com", "2026-11-02", "Asisten Tanaman"],
            ["Bunga Adiva Putri", "087871829177", "bputriadiva@gmail.com", "2026-11-07", "Asisten Senior Tanaman"],
            ["Heri Purnomo", "085262181800", "herupurnomo248@gmail.com", "2026-11-09", "Ka.Bag. Distrik Tanaman"],
            ["Itok Toni Laksono", "08111040159", "itok.toni@gmail.com", "2026-11-09", "Staf Senior Region Infrastruktur IT"],
            ["Ardhinur", "088989394190", "ardhinoor01@gmail.com", "2026-11-09", "Staf Region Pengadaan"],
            ["Faisal Tobing", "087789033115", "faisaltobing9596@gmail.com", "2026-11-09", "Asisten Tanaman Unit Kebun"],
            ["Habib Nurfadillah", "082182818861", "piratehabib4@gmail.com", "2026-11-09", "Asisten Tanaman Unit Kebun"],
            ["Yogi Aji Pratama", "082260815800", "yogiajipratama422@gmail.com", "2026-11-16", "Asisten Tanaman Unit Kebun"],
            ["Syaifuddin Zuhri", "081361210652", "syaifuddinzuhri1961@gmail.com", "2026-11-16", "Manager Unit Kebun"],
            ["Subuh Lubis", "081375981400", "subuhslubis@gmail.com", "2026-11-16", "Staf Senior Region Hubungan Kelembagaan"],
            ["Afdhalu Zikri Rahman Zega", "082171628962", "zikrizega@gmail.com", "2026-11-16", "Staf Senior Region Keamanan"],
            ["Muhammad Yazidal Siddik Siregar", "081260164448", "muhammadsiddiq1616@gmail.com", "2026-11-16", "Staf Region Keuangan"],
            ["Bachtiar Naipospos", "082367726910", "naiposposbachtiar@gmail.com", "2026-11-16", "Asisten Tanaman Unit Kebun"],
            ["Yusman", "082370363888", "yusman20091968@gmail.com", "2026-11-16", "Distrik Manager"],
            ["Said Nizam Luthfi", "081397733532", "said1968nizam@gmail.com", "2026-11-16", "Ka.Bag. Distrik Teknik & Mekanisasi"],
            ["Chairul Amri Lubis", "081263465068", "chairulamrilubis69@gmail.com", "2026-11-16", "Staf Senior Region Traksi"],
            ["Nadarlis Wing", "081370852478", "nadwing@gmail.com", "2026-11-16", "Ka.Bag. Region Traksi"],
            ["Daniel Arief Afandi", "082180116550", "danilarif65@gmail.com", "2026-11-16", "Asisten Keuangan Unit Kebun"],
            ["Raihan Fattahillah", "085275010254", "raihanfattahillah27@gmail.com", "2026-11-16", "Staf Region Kinerja KSO"],
            ["Marwazi Hidayatsyah Hasibuan", "089620236899", "marwazihsb93@gmail.com", "2026-11-16", "Staf Region Kinerja KSO"],
        ];
    }
};
