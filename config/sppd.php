<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Komponen biaya SPPD per hari (rupiah)
    |--------------------------------------------------------------------------
    | Dipakai sebagai default saat SPPD dibuat; finance boleh mengubah
    | per peserta saat verifikasi. Ubah via .env.
    */
    'uang_harian' => env('SPPD_UANG_HARIAN', 200000),
    'uang_makan' => env('SPPD_UANG_MAKAN', 200000),
    'uang_penginapan' => env('SPPD_UANG_PENGINAPAN', 0),

    // Tarif tunggal lama (kompatibilitas, tidak dipakai cetakan baru).
    'tarif_harian' => env('SPPD_TARIF_HARIAN', 150000),

    /*
    |--------------------------------------------------------------------------
    | Penandatangan default SPPD
    |--------------------------------------------------------------------------
    | Nama (bold) + jabatan (di bawahnya) pada blok tanda tangan cetakan.
    | Dipakai bila SPPD tidak mengisi penandatangan sendiri. Ubah via .env.
    */
    'penandatangan_nama' => env('SPPD_TTD_NAMA', 'Darmansyah Siregar'),
    'penandatangan_jabatan' => env('SPPD_TTD_JABATAN', 'Chief Region Officer Regional IX Kalteng 2'),
];
