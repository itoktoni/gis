<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\KebunSummaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KebunController extends Controller
{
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
