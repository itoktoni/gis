<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DashboardKebunController;
use App\Http\Controllers\DisplayController;
use App\Http\Controllers\ValidateController;
use App\Http\Controllers\WebsiteSettingController;
use App\Models\Notification;
use App\Services\CentrifugoService;
use Buki\AutoRoute\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

Route::middleware('auth')->post('/centrifugo/token', function (Request $request) {
    if (! config('centrifugo.enabled')) {
        return response()->json(['token' => 'disabled']);
    }

    $centrifugo = app(CentrifugoService::class);
    $user = Auth::user();

    if ($request->input('channel')) {
        return response()->json([
            'token' => $centrifugo->generateSubscriptionToken((string) $user->id, $request->input('channel')),
        ]);
    }

    return response()->json([
        'token' => $centrifugo->generateConnectionToken((string) $user->id),
    ]);
});

// Validasi foto bersifat publik (lihat docblock ValidateController::form).
// Web app iOS login via token API, bukan sesi web — jadi form upload tidak boleh
// berada di dalam middleware auth. Logika validasi tetap memakai ValidationService.
Route::get('/validate/{id}', [ValidateController::class, 'show'])->name('validate.byId');
Route::get('/validate', [ValidateController::class, 'form'])->name('validate.form');
Route::post('/validate', [ValidateController::class, 'verify'])->name('validate.check');

// Check-in via web — fallback untuk iOS / perangkat tanpa aplikasi native.
// Halaman ini login & menandatangani payload sendiri, lalu memanggil API yang
// sama dengan android-app (POST /api/absensi/checkin).
//
// PENTING: URL tidak boleh sama dengan nama folder aset di public/, kalau tidak
// nginx mengira itu direktori dan membalas 301 → 403 (directory index forbidden).
// Aset ada di public/ci-web/, URL-nya /checkin-web.
Route::get('/checkin-web', function (Request $request) {
    // Check-in via web adalah fallback iOS (tidak ada app native karena tidak ada Mac).
    // Hanya iPhone/iPad yang boleh — Android wajib pakai APK, desktop juga ditolak.
    $ua = $request->userAgent() ?? '';

    // iPadOS mode desktop melaporkan UA "Macintosh"; client hint Sec-CH-UA-Mobile
    // dipakai untuk tetap mengenalinya sebagai perangkat iOS.
    $isIpadDesktopMode = str_contains($ua, 'Macintosh')
        && $request->header('Sec-CH-UA-Platform') === '"macOS"'
        && $request->header('Sec-CH-UA-Mobile') === '?1';

    $isIos = preg_match('/(iphone|ipad|ipod)/i', $ua) === 1 || $isIpadDesktopMode;

    return view($isIos ? 'checkin-ios' : 'checkin-ios-blocked');
})->name('checkin.ios');

// Jembatan sesi web → API. Kalau user sudah login di domain yang sama,
// halaman check-in tidak perlu meminta email/password lagi: token API &
// checkin_secret diambil dari sesi web yang sudah ada.
// Tidak pakai middleware auth supaya bisa membalas JSON 401 (bukan redirect HTML).
Route::post('/checkin-web/session', function (Request $request) {
    if (! Auth::check()) {
        return response()->json(['message' => 'Belum ada sesi web.'], 401);
    }

    $user = Auth::user();
    $checkinSecret = app(\App\Services\CheckinService::class)->ensureSecretFor($user);

    return response()->json([
        'access_token' => $user->createToken('checkin-web')->plainTextToken,
        'user' => [
            'id' => $user->id,
            'name' => $user->name,
            'role' => $user->role,
            'kebun' => $user->hasKebun?->kebun_nama,
            'distrik' => $user->hasDistrik?->distrik_nama,
            'distrik_id' => $user->user_id_distrik,
            'kebun_id' => $user->user_id_kebun,
        ],
        'checkin_secret' => $checkinSecret,
    ]);
});

Route::redirect('/checkin', '/checkin-web')->name('checkin');
Route::redirect('/checkin-ios', '/checkin-web'); // alias lama

Route::middleware(['auth', 'access'])->group(function () {

    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('dashboard-kebun', DashboardKebunController::class)->name('dashboard-kebun');

    Route::get('display', DisplayController::class)->name('display');

    Route::auto('/user', 'UsersController', ['name' => 'user']);

    // Management BBM: master kendaraan, pengambilan, dan jatah bulanan.
    Route::auto('/bbm-kendaraan', 'BbmKendaraanController', ['name' => 'bbm-kendaraan']);

    Route::auto('/bbm-pengambilan', 'BbmPengambilanController', ['name' => 'bbm-pengambilan']);

    Route::auto('/bbm-jatah', 'BbmJatahController', ['name' => 'bbm-jatah', 'only' => ['getTable']]);

    Route::auto('/bbm-report', 'BbmReportController', ['name' => 'bbm-report', 'only' => ['getTable', 'getPrint', 'getExportExcel']]);

    Route::auto('/bbm-verifikasi', 'BbmVerifikasiController', ['name' => 'bbm-verifikasi', 'only' => ['getTable', 'getVerify', 'postVerify', 'getExportPdf']]);

    Route::auto('/kebun', 'KebunController', ['name' => 'kebun']);

    Route::auto('/blok', 'BlokController', ['name' => 'blok']);

    Route::auto('/pt', 'PtController', ['name' => 'pt']);

    Route::auto('/distrik', 'DistrikController', ['name' => 'distrik']);

    Route::auto('/vendor', 'VendorController', ['name' => 'vendor']);

    Route::auto('/divisi', 'DivisiController', ['name' => 'divisi']);

    Route::auto('/voucher', 'VoucherController', ['name' => 'voucher']);

    Route::auto('/voucher-status', 'VoucherStatusController', ['name' => 'voucher-status']);

    Route::auto('/masalah', 'MasalahController', ['name' => 'masalah']);

    Route::auto('/masalah-report', 'MasalahReportController', ['name' => 'masalah-report', 'only' => ['getTable', 'getPrint', 'getExportExcel']]);

    Route::auto('/cuti', 'CutiController', ['name' => 'cuti']);

    Route::auto('/cuti-report', 'CutiReportController', ['name' => 'cuti-report', 'only' => ['getTable', 'getPrint', 'getExportExcel']]);

    Route::auto('/lhp', 'LhpController', ['name' => 'lhp']);

    Route::auto('/lhp-report', 'LhpReportController', ['name' => 'lhp-report', 'only' => ['getTable', 'getTableBlok', 'getPrint', 'getExportExcel', 'getBlok', 'getExportBlok']]);

    Route::auto('/objek', 'ObjekController', ['name' => 'objek']);

    Route::auto('/kunjungan', 'KunjunganController', ['name' => 'kunjungan']);

    Route::auto('/checkin-report', 'CheckinReportController', ['name' => 'checkin-report', 'only' => ['getTable', 'getShow', 'getSummary', 'getPrintSummary', 'getPrint', 'getExportPdf', 'getExportExcel', 'getDelete', 'postDelete']]);

    Route::auto('/kms/document', 'KmsDocumentController', ['name' => 'kms-document']);

    Route::auto('/surat', 'SuratController', ['name' => 'surat']);

    Route::auto('/jabatan', 'JabatanController', ['name' => 'jabatan']);

    Route::auto('/agenda', 'AgendaController', ['name' => 'agenda']);

    Route::auto('/sppd', 'SppdController', ['name' => 'sppd']);

    // Export DOCX LPJ per peserta — AJAX/file, di luar pola CRUD.
    Route::get('/sppd/export-docx/{id}', [\App\Http\Controllers\SppdController::class, 'getExportDocx'])->name('sppd.getExportDocx');

    // Upload gambar dari editor WYSIWYG (TinyMCE) — AJAX, di luar pola CRUD.
    Route::post('/sppd/editor-upload', [\App\Http\Controllers\SppdController::class, 'postEditorUpload'])->name('sppd.postEditorUpload');

    Route::auto('/surat-template', 'SuratTemplateController', ['name' => 'surat-template']);

    Route::get('/native-bridge-test', function () {
        return view('pages.settings.native-bridge-test');
    })->name('native-bridge-test');

    // Kelola APK update otomatis (khusus admin/developer, dicek di controller).
    Route::get('/apk-update', [\App\Http\Controllers\ApkUpdateController::class, 'getForm'])->name('apk-update');
    Route::post('/apk-update', [\App\Http\Controllers\ApkUpdateController::class, 'postSave'])->name('apk-update.save');

    Route::get('/settings/website', [WebsiteSettingController::class, 'index'])->name('settings.website');
    Route::post('/settings/website', [WebsiteSettingController::class, 'save'])->name('settings.website.save');

    Route::prefix('notifications-web')->group(function () {
        Route::get('/', function (Request $request) {
            $notifications = Notification::where('user_id', Auth::id())
                ->orderByDesc('created_at')
                ->limit($request->input('limit', 50))
                ->get();

            $unreadCount = Notification::where('user_id', Auth::id())
                ->where('read', false)
                ->count();

            return response()->json([
                'notifications' => $notifications->map(fn ($n) => [
                    'id' => $n->id,
                    'icon' => $n->icon,
                    'iconColor' => $n->icon_color,
                    'title' => $n->title,
                    'body' => $n->body,
                    'url' => $n->url,
                    'type' => $n->type,
                    'read' => $n->read,
                    'time' => $n->created_at?->diffForHumans() ?? '',
                    'created_at' => $n->created_at->toIso8601String(),
                ]),
                'unread_count' => $unreadCount,
            ]);
        });

        Route::put('/{id}/read', function (int $id) {
            $notification = Notification::where('user_id', Auth::id())->findOrFail($id);
            $notification->update(['read' => true]);

            return response()->json(['message' => 'Marked as read']);
        });

        Route::put('/read-all', function () {
            Notification::where('user_id', Auth::id())
                ->where('read', false)
                ->update(['read' => true]);

            return response()->json(['message' => 'All marked as read']);
        });
    });
});

require __DIR__.'/settings.php';
