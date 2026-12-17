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

        // Sertakan distrik agar HP bisa memfilter kebun per distrik (client-side).
        $map = \App\Models\Kebun::with('hasDistrik')
            ->whereIn('kebun_id', array_keys(kebunOptions()))
            ->get()->keyBy('kebun_id');
        foreach ($out as &$row) {
            $k = $map->get($row['id']);
            $row['nama'] = $k?->kebun_nama;
            $row['distrik_id'] = $k?->kebun_id_distrik;
            $row['distrik'] = $k?->hasDistrik?->distrik_nama;
            $row['pt_id'] = $k?->kebun_id_pt;
            $row['pt'] = $k?->hasPt?->pt_nama;
        }

        return response()->json(['data' => $out]);
    }

    /**
     * Opsi PT untuk dropdown filter HP (scope hak akses user via kebunnya).
     * GET /api/pt-options (auth:sanctum)
     */
    public function ptOptions(): JsonResponse
    {
        $ids = allowedKebunIds();
        $q = \App\Models\Pt::orderBy('pt_nama');
        if ($ids !== null) {
            $q->whereHas('hasKebun', fn ($w) => $w->whereIn('kebun_id', $ids));
        }
        $out = $q->get()->map(fn ($p) => [
            'id' => $p->pt_id,
            'name' => $p->pt_nama,
        ])->values();

        return response()->json(['data' => $out]);
    }

    /**
     * Opsi distrik untuk dropdown filter HP (scope hak akses user via kebunnya).
     * GET /api/distrik-options (auth:sanctum)
     */
    public function distrikOptions(): JsonResponse
    {
        $ids = allowedKebunIds();
        $q = \App\Models\Distrik::orderBy('distrik_nama');
        if ($ids !== null) {
            $q->whereHas('hasKebun', fn ($w) => $w->whereIn('kebun_id', $ids));
        }
        $out = $q->get()->map(fn ($d) => [
            'id' => $d->distrik_id,
            'name' => \App\Models\Distrik::labelKodeNama($d),
        ])->values();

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
        $kebuns = \App\Models\Kebun::with(['hasPt', 'hasDistrik'])->orderBy('kebun_nama')
            ->when(allowedKebunIds(), fn ($q, $ids) => $q->whereIn('kebun_id', $ids))
            ->get()->keyBy('kebun_id');
        foreach (kebunOptions() as $id => $label) {
            $a = $agg->get($id);
            $k = $kebuns->get($id);
            $out[] = [
                'id' => $id,
                'name' => $label,
                'kebun' => $k?->kebun_nama,
                'total' => (int) ($a->total ?? 0),
                'open' => (int) ($a->open ?? 0),
                'proses' => (int) ($a->proses ?? 0),
                'selesai' => (int) ($a->selesai ?? 0),
                'terakhir' => $a->terakhir ?? null,
                'pt' => $k?->hasPt?->pt_nama,
                'distrik' => $k?->hasDistrik?->distrik_nama,
                'distrik_kode' => $k?->hasDistrik?->distrik_kode,
                'region' => $k?->hasDistrik?->distrik_keterangan,
                'kabupaten' => $k?->kebun_kabupaten,
                'luas_dikelola' => $k?->kebun_luas_dikelola,
                'total_areal' => $k?->kebun_total_areal,
                'keterangan' => $k?->kebun_keterangan,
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
            Masalah::with(['hasKebun', 'hasPencatat', 'hasKomentar.hasUser'])->orderByDesc('masalah_tanggal')->orderByDesc('masalah_id'),
            'masalah_id_kebun'
        )->when($request->filled('kebun_id'), fn ($q) => $q->where('masalah_id_kebun', $request->input('kebun_id')))
        ->when($request->filled('status'), fn ($q) => $q->where('masalah_status', $request->input('status')))
        ->limit(100)->get()->map(fn (Masalah $m) => [
            'id' => $m->masalah_id,
            'tanggal' => $m->masalah_tanggal?->toDateString(),
            'kebun_id' => $m->masalah_id_kebun,
            'kebun' => $m->hasKebun?->kebun_nama,
            'created_by' => $m->created_by,
            'pencatat' => $m->hasPencatat?->name,
            'permasalahan' => $m->masalah_permasalahan,
            'kondisi' => $m->masalah_kondisi,
            'dampak' => $m->masalah_dampak,
            'penyebab' => $m->masalah_penyebab,
            'rtl' => $m->masalah_rtl,
            'status' => $m->masalah_status,
            'status_label' => $m->status_label,
            'file_url' => $m->file_url ? url($m->file_url) : null,
            'file_src' => \App\Http\Controllers\Api\FileController::signed($m->masalah_file),
            'dokumen_url' => $m->dokumen_url ? url($m->dokumen_url) : null,
            'dokumen_urls' => array_map(fn ($p) => url($p), $m->dokumenUrls()),
            'dokumen_srcs' => array_values(array_filter(array_map(fn ($p) => \App\Http\Controllers\Api\FileController::signed($p), $m->dokumenUrls()))),
            'links' => $m->linkList(),
            'komentar' => $m->hasKomentar->map(fn (\App\Models\MasalahKomentar $k) => [
                'id' => $k->id,
                'isi' => $k->isi,
                'user' => $k->hasUser?->name,
                'file_url' => $k->file_url ? url($k->file_url) : null,
                'file_src' => \App\Http\Controllers\Api\FileController::signed($k->file),
                'links' => $k->linkList(),
                'created_at' => $k->created_at?->toDateTimeString(),
            ])->all(),
        ]);

        return response()->json(['data' => $rows]);
    }

    /**
     * Ubah isi laporan (teks + status + link).
     * PUT /api/masalah/{id} (auth:sanctum)
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $model = scopeKebun(Masalah::query(), 'masalah_id_kebun')->findOrFail($id);
        // Hanya pencatat (atau data lama tanpa pemilik) yang boleh mengubah laporan
        if ($model->created_by && (int) $model->created_by !== (int) $request->user()?->id) {
            return response()->json(['message' => 'Hanya pencatat laporan yang boleh mengubah. Silakan tambah info.'], 403);
        }
        $data = $request->validate([
            'masalah_tanggal' => 'sometimes|nullable|date',
            'masalah_permasalahan' => 'sometimes|required|string|max:500',
            'masalah_kondisi' => 'sometimes|nullable|string',
            'masalah_dampak' => 'sometimes|nullable|string',
            'masalah_penyebab' => 'sometimes|nullable|string',
            'masalah_rtl' => 'sometimes|nullable|string',
            'masalah_status' => 'sometimes|required|in:open,proses,selesai',
            'masalah_link' => 'sometimes|nullable|string',
        ]);
        if (array_key_exists('masalah_link', $data)) {
            $data['masalah_link'] = self::normalizeLink($data['masalah_link']);
        }
        $model->update($data);

        return response()->json([
            'message' => 'Laporan diperbarui.',
            'data' => ['id' => $model->masalah_id],
        ]);
    }

    /**
     * Ubah status laporan (pencatat menutup/meneruskan laporan).
     * POST /api/masalah/{id}/status (auth:sanctum)
     */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $model = scopeKebun(Masalah::query(), 'masalah_id_kebun')->findOrFail($id);
        if ($model->created_by && (int) $model->created_by !== (int) $request->user()?->id) {
            return response()->json(['message' => 'Hanya pencatat laporan yang boleh mengubah status. Silakan tambah info.'], 403);
        }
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
        $kebunRule = 'nullable|exists:kebun,kebun_id'.(allowedKebunIds() ? '|in:'.implode(',', allowedKebunIds()) : '');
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

        // HP tidak mengirim kebun → pakai kebun default dari master Users.
        if (empty($data['masalah_id_kebun']) && $request->user()?->user_id_kebun) {
            $kebunId = (int) $request->user()->user_id_kebun;
            if (allowedKebunIds() && ! in_array($kebunId, allowedKebunIds())) {
                return response()->json(['message' => 'Kebun tidak termasuk hak akses Anda.'], 422);
            }
            $data['masalah_id_kebun'] = $kebunId;
        }
        if (empty($data['masalah_id_kebun'])) {
            return response()->json(['message' => 'Kebun wajib diisi.'], 422);
        }

        $dok = $request->file('masalah_dokumen');
        if ($dok && ! is_array($dok)) {
            $request->validate(['masalah_dokumen' => 'file|max:10240|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png']);
        }

        $data['masalah_link'] = self::normalizeLink($request->input('masalah_link'));
        $data['masalah_status'] = 'open';
        $data['created_by'] = $request->user()?->id;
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

    /**
     * Daftar tambahan info sebuah laporan.
     * GET /api/masalah/{id}/komentar (auth:sanctum)
     */
    public function komentarIndex(Request $request, int $id): JsonResponse
    {
        $model = scopeKebun(Masalah::query(), 'masalah_id_kebun')->findOrFail($id);

        return response()->json(['data' => $model->hasKomentar->map(fn (\App\Models\MasalahKomentar $k) => [
            'id' => $k->id,
            'isi' => $k->isi,
            'user' => $k->hasUser?->name,
            'file_url' => $k->file_url ? url($k->file_url) : null,
            'file_src' => \App\Http\Controllers\Api\FileController::signed($k->file),
            'links' => $k->linkList(),
            'created_at' => $k->created_at?->toDateTimeString(),
        ])]);
    }

    /**
     * Tambah info/data ke laporan (semua user berhak, pemilik tidak harus).
     * POST /api/masalah/{id}/komentar (auth:sanctum)
     */
    public function komentarStore(Request $request, int $id): JsonResponse
    {
        $model = scopeKebun(Masalah::query(), 'masalah_id_kebun')->findOrFail($id);
        $data = $request->validate([
            'isi' => 'required|string',
            'file' => 'nullable|image|max:5120',
            'link' => 'nullable|string',
        ]);
        $data['masalah_id'] = $model->masalah_id;
        $data['user_id'] = $request->user()?->id;
        $data['link'] = self::normalizeLink($request->input('link'));
        if ($request->hasFile('file')) {
            $data['file'] = uploadFile($request->file('file'), 'masalah_komentar', ['max_size' => 5120]);
        }
        $k = \App\Models\MasalahKomentar::create($data);

        return response()->json([
            'message' => 'Info tambahan tersimpan.',
            'data' => ['id' => $k->id],
        ], 201);
    }

    /**
     * Hapus laporan (hanya pencatat).
     * DELETE /api/masalah/{id} (auth:sanctum)
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $model = scopeKebun(Masalah::query(), 'masalah_id_kebun')->findOrFail($id);
        if ($model->created_by && (int) $model->created_by !== (int) $request->user()?->id) {
            return response()->json(['message' => 'Hanya pencatat laporan yang boleh menghapus.'], 403);
        }
        $model->delete();

        return response()->json(['message' => 'Laporan dihapus.']);
    }

    private static function normalizeLink($value): ?string
    {
        $links = is_array($value) ? $value : preg_split('/[\r\n,]+/', (string) $value);
        $links = array_values(array_unique(array_filter(array_map('trim', $links))));
        if (empty($links)) return null;

        return count($links) === 1 ? $links[0] : json_encode($links);
    }
}
