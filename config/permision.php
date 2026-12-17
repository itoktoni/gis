<?php

/*
|--------------------------------------------------------------------------
| Permission restriction matrix (deny-based).
|--------------------------------------------------------------------------
| $restrict[role][module][] = aksi yang DITOLAK (BasePolicy me-deny).
| Kunci modul cukup prefix (lhp, voucher, ...) — BasePolicy juga
| mencocokkan nama route penuh (voucher.getTable).
|
| $allow di bawah adalah sumber tunggal: semua modul di luar daftar
| allow otomatis di-deny untuk semua aksi yang dikenal.
*/

// Semua aksi policy yang dikenal (BasePolicy + custom per modul).
$denyActions = [
    'table', 'show', 'create', 'save', 'update', 'delete',
    'prepare', 'prepareSo', 'storeship',
    'status', 'pay', 'import', 'exportexcel', 'print',
    'exportpdf', 'exportdocx', 'generate', 'chat', 'download',
    'approve', 'sisa', 'report', 'downloaddocx',
    'sppd', 'nomorpreview', 'lpj', 'verify', 'penyelesaian',
];

// Semua prefix modul yang ada di routes/web.php.
$allModules = [
    'dashboard',
    'dashboard-kebun',
    'display',
    'validate',
    'user',
    'bbm-kendaraan',
    'bbm-pengambilan',
    'bbm-jatah',
    'bbm-report',
    'bbm-verifikasi',
    'kebun',
    'pt',
    'distrik',
    'blok',
    'jabatan',
    'agenda',
    'vendor',
    'divisi',
    'voucher',
    'voucher-status',
    'masalah',
    'masalah-report',
    'cuti',
    'cuti-report',
    'lhp',
    'lhp-report',
    'objek',
    'kunjungan',
    'checkin-report',
    'kms-document',
    'surat',
    'sppd',
    'surat-template',
    'settings',
    'native-bridge-test',
    'apk-update',
    'notifications-web',
];

// Modul yang BOLEH diakses per role fungsi.
// Role "user" (Pengguna Biasa): hanya Dashboard (versi checkin) + Report Check-In milik sendiri.
$allow = [
    'user' => ['dashboard', 'checkin-report', 'validate'],
    'tanaman' => ['dashboard', 'lhp', 'lhp-report', 'kunjungan', 'checkin-report', 'blok'],
    'finance' => ['dashboard', 'voucher', 'voucher-status', 'vendor', 'sppd'],
    'sekretaris' => ['dashboard', 'surat', 'sppd', 'surat-template'],
    'sdm' => ['dashboard', 'bbm-kendaraan', 'bbm-pengambilan', 'bbm-jatah', 'bbm-report', 'bbm-verifikasi', 'surat', 'sppd', 'surat-template'],
    'managerkebun' => ['dashboard', 'checkin-report', 'validate'],
    'distrik' => ['dashboard', 'kebun', 'blok', 'lhp', 'lhp-report', 'masalah', 'masalah-report', 'kunjungan', 'checkin-report'],
];

$restrict = [];

// Pengguna Biasa: KMS hanya baca + tanya jawab, tanpa tulis/hapus.
$restrict['user']['kms-document'] = ['create', 'save', 'update', 'delete'];

// Pengguna Biasa di Report Check-In: hanya lihat/cetak/unduh milik sendiri,
// tanpa tulis/hapus. Pembatasan "milik sendiri" ditegakkan di controller
// (scope user_id) + getShow.
$restrict['user']['checkin-report'] = ['create', 'save', 'update', 'delete'];

// Sekretaris: kelola SPPD + LPJ, tanpa verifikasi/bayar (ranah finance).
$restrict['sekretaris']['sppd'] = ['verify', 'pay'];

foreach ($allow as $role => $modules) {
    foreach (array_diff($allModules, $modules) as $blocked) {
        $restrict[$role][$blocked] = $denyActions;
    }
}

return $restrict;
