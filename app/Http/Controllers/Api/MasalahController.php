<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Masalah;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MasalahController extends Controller
{
    /**
     * Opsi kebun untuk dropdown form HP (difilter sesuai hak akses user).
     * GET /api/masalah/kebun-options (auth:sanctum)
     */
    public function kebunOptions(): JsonResponse
    {
        $out = [];
        foreach (kebunOptions() as $id => $label) {
            $out[] = ['id' => $id, 'name' => $label];
        }

        return response()->json(['data' => $out]);
    }

    /**
     * Ringkasan per kebun: total + status + laporan terakhir (scope hak akses user).
     * GET /api/kebun/summary (auth:sanctum)
     */
    public function kebunSummary(): JsonResponse
    {
        $agg = scopeKebun(Masalah::query(), 'masalah_id_kebun')
            ->selectRaw('masalah_id_kebun as id, COUNT(*) as total, SUM(masalah_status = ?) as open, SUM(masalah_status = ?) as proses, SUM(masalah_status = ?) as selesai, MAX(masalah_tanggal) as terakhir', ['open', 'proses', 'selesai'])
            ->groupBy('masalah_id_kebun')
            ->get()->keyBy('id');

        $out = [];
        foreach (kebunOptions() as $id => $label) {
            $a = $agg->get($id);
            $out[] = [
                'id' => $id,
                'name' => $label,
                'total' => (int) ($a->total ?? 0),
                'open' => (int) ($a->open ?? 0),
                'proses' => (int) ($a->proses ?? 0),
                'selesai' => (int) ($a->selesai ?? 0),
                'terakhir' => $a->terakhir ?? null,
            ];
        }

        return response()->json(['data' => $out]);
    }

    /**
     * Daftar laporan masalah milik user (scope kebun).
     * GET /api/masalah (auth:sanctum)
     */
    public function index(Request $request): JsonResponse
    {
        $rows = scopeKebun(
            Masalah::with('hasKebun')->orderByDesc('masalah_tanggal')->orderByDesc('masalah_id'),
            'masalah_id_kebun'
        )->when($request->filled('kebun_id'), fn ($q) => $q->where('masalah_id_kebun', $request->input('kebun_id')))
        ->when($request->filled('status'), fn ($q) => $q->where('masalah_status', $request->input('status')))
        ->limit(100)->get()->map(fn (Masalah $m) => [
            'id' => $m->masalah_id,
            'tanggal' => $m->masalah_tanggal?->toDateString(),
            'kebun_id' => $m->masalah_id_kebun,
            'kebun' => $m->hasKebun?->kebun_nama,
            'permasalahan' => $m->masalah_permasalahan,
            'kondisi' => $m->masalah_kondisi,
            'dampak' => $m->masalah_dampak,
            'penyebab' => $m->masalah_penyebab,
            'rtl' => $m->masalah_rtl,
            'status' => $m->masalah_status,
            'status_label' => $m->status_label,
            'file_url' => $m->file_url ? url($m->file_url) : null,
            'dokumen_url' => $m->dokumen_url ? url($m->dokumen_url) : null,
            'dokumen_urls' => array_map(fn ($p) => url($p), $m->dokumenUrls()),
            'links' => $m->linkList(),
        ]);

        return response()->json(['data' => $rows]);
    }

    /**
     * Ubah status laporan (pencatat menutup/meneruskan laporan).
     * POST /api/masalah/{id}/status (auth:sanctum)
     */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $model = scopeKebun(Masalah::query(), 'masalah_id_kebun')->findOrFail($id);
        $data = $request->validate(['status' => 'required|in:open,proses,selesai']);
        $model->update(['masalah_status' => $data['status']]);

        return response()->json([
            'message' => 'Status laporan diubah.',
            'data' => ['id' => $model->masalah_id, 'status' => $model->masalah_status, 'status_label' => $model->status_label],
        ]);
    }

    /**
     * Simpan laporan masalah dari HP (multipart: field + masalah_file + masalah_dokumen).
     * POST /api/masalah (auth:sanctum)
     */
    public function store(Request $request): JsonResponse
    {
        $kebunRule = 'required|exists:kebun,kebun_id'.(allowedKebunIds() ? '|in:'.implode(',', allowedKebunIds()) : '');
        $data = $request->validate([
            'masalah_id_kebun' => $kebunRule,
            'masalah_tanggal' => 'nullable|date',
            'masalah_permasalahan' => 'required|string|max:500',
            'masalah_kondisi' => 'nullable|string',
            'masalah_dampak' => 'nullable|string',
            'masalah_penyebab' => 'nullable|string',
            'masalah_rtl' => 'nullable|string',
            'masalah_file' => 'nullable|image|max:5120',
            'masalah_dokumen' => 'nullable',
            'masalah_dokumen.*' => 'file|max:10240|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png',
            'masalah_link' => 'nullable|string',
        ]);

        $dok = $request->file('masalah_dokumen');
        if ($dok && ! is_array($dok)) {
            $request->validate(['masalah_dokumen' => 'file|max:10240|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png']);
        }

        $data['masalah_link'] = self::normalizeLink($request->input('masalah_link'));
        $data['masalah_status'] = 'open';
        $data['masalah_tanggal'] ??= now()->toDateString();

        if ($request->hasFile('masalah_file')) {
            $data['masalah_file'] = uploadFile($request->file('masalah_file'), 'masalah', ['max_size' => 5120]);
        }

        if ($request->hasFile('masalah_dokumen')) {
            $files = $request->file('masalah_dokumen');
            $files = is_array($files) ? $files : [$files];
            $paths = [];
            foreach ($files as $f) {
                if ($f && $f->isValid()) {
                    $paths[] = $f->storeAs('masalah_dokumen', sanitizeFileName($f->getClientOriginalName()), 'public');
                }
            }
            if (! empty($paths)) {
                $data['masalah_dokumen'] = count($paths) === 1 ? $paths[0] : json_encode($paths);
            }
        }

        $model = Masalah::create($data);

        return response()->json([
            'message' => 'Laporan tersimpan.',
            'data' => ['id' => $model->masalah_id],
        ], 201);
    }

    private static function normalizeLink($value): ?string
    {
        $links = is_array($value) ? $value : preg_split('/[\r\n,]+/', (string) $value);
        $links = array_values(array_unique(array_filter(array_map('trim', $links))));
        if (empty($links)) return null;

        return count($links) === 1 ? $links[0] : json_encode($links);
    }
}
