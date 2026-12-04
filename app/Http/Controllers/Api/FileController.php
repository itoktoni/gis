<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FileController extends Controller
{
    /**
     * Sajikan file lampiran via URL bertanda tangan (berlaku 7 hari).
     * Cocok untuk <img> di HP yang tidak bisa kirim header Authorization.
     * GET /api/f?path=...&expires=...&signature=...
     */
    public function show(Request $request)
    {
        if (! $request->hasValidSignature()) {
            return response()->json(['message' => 'Tautan file kedaluwarsa.'], 403);
        }
        $path = (string) $request->query('path', '');
        // Batasi hanya folder lampiran yang aman
        if (! preg_match('#^(masalah|masalah_dokumen|masalah_komentar|checkins|users|avatars|uploads)/[A-Za-z0-9_.\-/]+$#', $path)) {
            return response()->json(['message' => 'Path tidak diizinkan.'], 403);
        }
        $full = storage_path('app/public/'.$path);
        if (! is_file($full)) {
            return response()->json(['message' => 'File tidak ditemukan.'], 404);
        }

        return response()->file($full);
    }

    public static function signed(?string $path): ?string
    {
        if (empty($path)) return null;
        // Paksa https bila aplikasi berjalan di https (hindari mixed-content di HP)
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        return URL::temporarySignedRoute('api.file', now()->addDays(7), ['path' => $path]);
    }
}
