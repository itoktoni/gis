<?php

use App\Http\Controllers\ApkUpdateController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UsersController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

// Info versi APK publik (untuk update otomatis tanpa Play Store, tanpa login).
// Datanya dikelola lewat halaman web "Update APK" (khusus admin/developer).
Route::get('/app/version', [ApkUpdateController::class, 'version']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/me', [AuthController::class, 'me']);
    Route::put('/me', [AuthController::class, 'updateProfile']);

    Route::auto('/users', UsersController::class, ['name' => 'users']);

    // Absensi lapangan (check-in + titik kunjungan kebun)
    Route::get('/absensi/secret', [\App\Http\Controllers\Api\AbsensiController::class, 'secret']);
    Route::get('/absensi/stats', [\App\Http\Controllers\Api\AbsensiController::class, 'stats']);
    Route::get('/absensi/kunjungan', [\App\Http\Controllers\Api\AbsensiController::class, 'kunjungan']);
    Route::post('/absensi/checkin', [\App\Http\Controllers\Api\AbsensiController::class, 'store']);
    Route::get('/absensi/checkins', [\App\Http\Controllers\Api\AbsensiController::class, 'index']);
    // Tanda tangan digital (port digitalsignature)
    Route::get('/absensi/reminder-config', [\App\Http\Controllers\Api\AbsensiController::class, 'reminderConfig']);
    // Laporan masalah / Catat (port portabel web masalah/create)
    Route::get('/masalah/kebun-options', [\App\Http\Controllers\Api\MasalahController::class, 'kebunOptions']);
    Route::get('/distrik-options', [\App\Http\Controllers\Api\MasalahController::class, 'distrikOptions']);
    Route::get('/pt-options', [\App\Http\Controllers\Api\MasalahController::class, 'ptOptions']);
    Route::get('/kebun/summary', [\App\Http\Controllers\Api\MasalahController::class, 'kebunSummary']);
    Route::get('/kebun/{id}', [\App\Http\Controllers\Api\KebunController::class, 'show'])->whereNumber('id');
    Route::get('/kebun/{id}/summary', [\App\Http\Controllers\Api\KebunController::class, 'showSummary']);
    Route::post('/kebun/{id}/summary', [\App\Http\Controllers\Api\KebunController::class, 'storeSummary']);
    Route::get('/kebun/{id}/pdf', [\App\Http\Controllers\Api\KebunController::class, 'exportPdf'])->whereNumber('id');
    Route::get('/buku-pintar/dashboard', [\App\Http\Controllers\Api\BukuPintarController::class, 'dashboard']);
    Route::get('/karyawan', [\App\Http\Controllers\Api\BukuPintarController::class, 'karyawan']);
    Route::get('/karyawan-summary', [\App\Http\Controllers\Api\BukuPintarController::class, 'karyawanSummary']);
    Route::get('/karyawan/{id}', [\App\Http\Controllers\Api\BukuPintarController::class, 'karyawanShow'])->whereNumber('id');
    Route::get('/struktur', [\App\Http\Controllers\Api\BukuPintarController::class, 'struktur']);
    Route::get('/divisi', [\App\Http\Controllers\Api\BukuPintarController::class, 'divisi']);
    Route::get('/jabatan', [\App\Http\Controllers\Api\BukuPintarController::class, 'jabatan']);
    Route::get('/peraturan', [\App\Http\Controllers\Api\BukuPintarController::class, 'peraturan']);
    Route::get('/agenda', [\App\Http\Controllers\Api\BukuPintarController::class, 'agenda']);
    Route::get('/masalah', [\App\Http\Controllers\Api\MasalahController::class, 'index']);
    Route::post('/masalah', [\App\Http\Controllers\Api\MasalahController::class, 'store']);
    Route::put('/masalah/{id}', [\App\Http\Controllers\Api\MasalahController::class, 'update']);
    Route::delete('/masalah/{id}', [\App\Http\Controllers\Api\MasalahController::class, 'destroy']);
    Route::post('/masalah/{id}/status', [\App\Http\Controllers\Api\MasalahController::class, 'updateStatus']);
    Route::get('/masalah/{id}/komentar', [\App\Http\Controllers\Api\MasalahController::class, 'komentarIndex']);
    Route::post('/masalah/{id}/komentar', [\App\Http\Controllers\Api\MasalahController::class, 'komentarStore']);
    Route::post('/ttd/sign/image', [\App\Http\Controllers\Api\TtdController::class, 'signImage']);
    Route::post('/ttd/sign/pdf', [\App\Http\Controllers\Api\TtdController::class, 'signPdf']);
    Route::post('/ttd/sign/string', [\App\Http\Controllers\Api\TtdController::class, 'signString']);
    Route::get('/ttd/signatures', [\App\Http\Controllers\Api\TtdController::class, 'signatures']);
    Route::get('/ttd/signatures/stats', [\App\Http\Controllers\Api\TtdController::class, 'stats']);
    Route::get('/ttd/signatures/{id}', [\App\Http\Controllers\Api\TtdController::class, 'signatureShow']);
    Route::delete('/ttd/signatures/{id}', [\App\Http\Controllers\Api\TtdController::class, 'revoke']);
    Route::get('/ttd/keys', [\App\Http\Controllers\Api\TtdController::class, 'keys']);
    Route::post('/ttd/keys/regenerate', [\App\Http\Controllers\Api\TtdController::class, 'regenerateKeys']);
    Route::post('/ttd/validate', [\App\Http\Controllers\Api\TtdController::class, 'validateFile']);
    Route::get('/ttd/validate/{id}', [\App\Http\Controllers\Api\TtdController::class, 'validateById']);
});

// File lampiran via URL bertanda tangan (untuk <img> di HP — tanpa login, tapi wajib signature valid).
Route::get('/f', [\App\Http\Controllers\Api\FileController::class, 'show'])->name('api.file');
