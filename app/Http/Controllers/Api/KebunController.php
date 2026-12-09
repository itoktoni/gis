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

    /**
     * Unduh PDF infografis + summary satu kebun (dipakai aplikasi mobile).
     * GET /api/kebun/{id}/pdf (auth:sanctum)
     */
    public function exportPdf(Request $request, int $id)
    {
        $kebun = scopeKebun(\App\Models\Kebun::with(['hasPt', 'hasDistrik'])->where('kebun_id', $id), 'kebun_id')->firstOrFail();
        $masalah = \App\Models\Masalah::where('masalah_id_kebun', $kebun->kebun_id)
            ->orderByDesc('masalah_tanggal')->orderByDesc('masalah_id')->get();
        $summary = [
            'total' => $masalah->count(),
            'open' => $masalah->where('masalah_status', 'open')->count(),
            'proses' => $masalah->where('masalah_status', 'proses')->count(),
            'selesai' => $masalah->where('masalah_status', 'selesai')->count(),
            'terakhir' => $masalah->first()?->masalah_tanggal,
            'terlama' => $masalah->last()?->masalah_tanggal,
        ];

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::setOptions([
            'isRemoteEnabled' => true,
            'isHtml5ParserEnabled' => false,
            'dpi' => 96,
            'chroot' => [public_path(), storage_path('app/public')],
            'tempDir' => storage_path('app/dompdf-tmp'),
        ])->loadView('pages.kebun.pdf', [
            'model' => $kebun,
            'masalah' => $masalah,
            'summary' => $summary,
            'aiSummary' => app(KebunSummaryService::class)->latest($kebun->kebun_id)?->summary,
            'blokCount' => \App\Models\Blok::where('blok_id_kebun', $kebun->kebun_id)->count(),
            'lhpCount' => \App\Models\Lhp::where('lhp_id_kebun', $kebun->kebun_id)->count(),
            'generatedAt' => now(),
            'generatedBy' => $request->user()?->name,
        ])->setPaper('A4', 'portrait');

        return $pdf->download('infografis-'.str($kebun->kebun_nama)->slug('-')->toString().'-'.$kebun->kebun_id.'.pdf');
    }
}
