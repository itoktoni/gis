<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\KebunSummaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KebunController extends Controller
{
    /**
     * Detail satu kebun: seluruh informasi master (luas, areal, kabupaten, distrik, PT).
     * GET /api/kebun/{id} (auth:sanctum)
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $k = scopeKebun(\App\Models\Kebun::with(['hasPt', 'hasDistrik'])->where('kebun_id', $id), 'kebun_id')->firstOrFail();

        return response()->json(['data' => [
            'id' => $k->kebun_id,
            'name' => $k->kebun_nama,
            'pt' => $k->hasPt?->pt_nama,
            'distrik' => $k->hasDistrik?->distrik_nama,
            'kabupaten' => $k->kebun_kabupaten,
            'status' => $k->kebun_status,
            'sukarela' => $k->kebun_sukarela,
            'sepihak' => $k->kebun_sepihak,
            'luas_sitaan_satgas_pkh' => $k->kebun_luas_sitaan_satgas_pkh,
            'inti' => $k->kebun_inti,
            'plasma' => $k->kebun_plasma,
            'masyarakat' => $k->kebun_masyarakat,
            'areal_tanam' => $k->kebun_areal_tanam,
            'area_hutan' => $k->kebun_area_hutan,
            'lahan_terbuka_belukar' => $k->kebun_lahan_terbuka_belukar,
            'emplasemen' => $k->kebun_emplasemen,
            'areal_non_tanam' => $k->kebun_areal_non_tanam,
            'total_areal' => $k->kebun_total_areal,
            'luas_dikelola' => $k->kebun_luas_dikelola,
            'luas_ha' => $k->kebun_luas_ha,
            'keterangan' => $k->kebun_keterangan,
        ]]);
    }

    /**
     * Ambil ringkasan tersimpan terbaru satu kebun.
     * GET /api/kebun/{id}/summary (auth:sanctum)
     */
    public function showSummary(Request $request, int $id, KebunSummaryService $service): JsonResponse
    {
        scopeKebun(\App\Models\Kebun::query(), 'kebun_id')->findOrFail($id);
        $s = $service->latest($id);
        if (! $s) {
            return response()->json(['data' => null, 'message' => 'Belum ada summary. Ketuk Summary AI untuk membuat.']);
        }

        return response()->json(['data' => [
            'id' => $s->id,
            'summary' => $s->summary,
            'meta' => $s->meta,
            'created_at' => $s->created_at?->toDateTimeString(),
        ]]);
    }

    /**
     * Buat Summary AI kebun (rangkum laporan + isi PDF) dan simpan.
     * POST /api/kebun/{id}/summary (auth:sanctum)
     */
    public function storeSummary(Request $request, int $id, KebunSummaryService $service): JsonResponse
    {
        scopeKebun(\App\Models\Kebun::query(), 'kebun_id')->findOrFail($id);
        $s = $service->generate($id, $request->user()?->id);

        return response()->json([
            'message' => 'Summary AI tersimpan.',
            'data' => [
                'id' => $s->id,
                'summary' => $s->summary,
                'meta' => $s->meta,
                'created_at' => $s->created_at?->toDateTimeString(),
            ],
        ], 201);
    }
}
