<?php

namespace App\Http\Controllers;

use App\Concerns\ControllerTrait;
use App\Http\Requests\GeneralRequest;
use App\Models\Distrik;
use App\Models\Kebun;
use App\Models\Objek;
use App\Models\Pt;

class KebunController extends Controller
{
    use ControllerTrait {
        postCreate as protected traitPostCreate;
        postUpdate as protected traitPostUpdate;
    }

    protected function share($data = [])
    {
        $default = [
            'model' => $this->model,
            'ptOptions' => Pt::getCodeOptions(),
            'distrikOptions' => Distrik::getCodeOptions(),
            'statusOptions' => [
                'aktif' => 'Aktif',
                'nonaktif' => 'Nonaktif',
                'replanting' => 'Replanting',
            ],
            'objekMap' => Objek::select('objek_id', 'objek_nama', 'objek_jenis', 'objek_lat', 'objek_lng')->get(),
        ];

        return array_merge($default, $data);
    }

    public function __construct(Kebun $model)
    {
        $this->model = $model::getModel();
        $this->relationFilters = [
            'kebun_id_pt' => ['hasPt', ['pt_nama', 'pt_kode']],
            'kebun_id_distrik' => ['hasDistrik', ['distrik_nama', 'distrik_kode']],
        ];
    }

    public function postCreate(GeneralRequest $request)
    {
        $this->mergePolygon($request);

        return $this->traitPostCreate($request);
    }

    public function postUpdate(GeneralRequest $request, $id)
    {
        $this->mergePolygon($request);

        return $this->traitPostUpdate($request, $id);
    }

    /** Normalisasi GeoJSON mentah (tempel QGIS/UTM) ke Polygon lat/lng sebelum validasi. Tak dikenali = dikosongkan agar simpan tidak gagal. */
    private function mergePolygon(GeneralRequest $request): void
    {
        if ($request->exists('kebun_polygon')) {
            $raw = trim((string) $request->input('kebun_polygon'));
            $request->merge(['kebun_polygon' => $raw === '' ? null : \App\Services\UtmConverter::normalizePolygon($raw)]);
        }
    }

    protected function baseQuery()
    {
        return scopeKebun($this->model->with(['hasPt', 'hasDistrik'])->withCount(['hasMasalah as has_masalah_aktif_count' => fn ($q) => $q->where('masalah_status', '!=', 'selesai')]), 'kebun_id');
    }

    public function getTable(GeneralRequest $request)
    {
        $perPage = (int) $request->input('per_page', 25);
        $data = $this->getData()->paginate($perPage)->withQueryString();

        return $this->views($this->template(), [
            'data' => $data,
            'fields' => $this->getFields(),
        ]);
    }

    public function getShow(GeneralRequest $request, $id)
    {
        $kebun = scopeKebun($this->model->with(['hasPt', 'hasDistrik']), 'kebun_id')->findOrFail($id);
        $masalah = \App\Models\Masalah::where('masalah_id_kebun', $kebun->kebun_id)
            ->orderByDesc('masalah_tanggal')->orderByDesc('masalah_id')->get();
        $summary = $this->buildSummary($kebun, $masalah);

        return $this->views($this->template('show'), [
            'model' => $kebun,
            'masalah' => $masalah,
            'summary' => $summary,
            'aiSummary' => app(\App\Services\KebunSummaryService::class)->latest($kebun->kebun_id)?->summary,
        ]);
    }

    public function getSummary(GeneralRequest $request, $id)
    {
        $kebun = scopeKebun($this->model->query(), 'kebun_id')->findOrFail($id);
        $saved = app(\App\Services\KebunSummaryService::class)->generate($kebun->kebun_id, $request->user()?->id);
        $text = $saved->summary;

        if ($request->expectsJson() || $request->wantsJson() || $request->is('api/*')) {
            return response()->json(['summary' => $text]);
        }

        return redirect()->back()->with('ai_summary', $text);
    }

    /** PDF infografis + summary per kebun: GET /kebun/export-pdf/{id} (auto-route). */
    public function getExportPdf(GeneralRequest $request, $id)
    {
        $kebun = scopeKebun($this->model->with(['hasPt', 'hasDistrik']), 'kebun_id')->findOrFail($id);
        $masalah = \App\Models\Masalah::where('masalah_id_kebun', $kebun->kebun_id)
            ->orderByDesc('masalah_tanggal')->orderByDesc('masalah_id')->get();
        $summary = $this->buildSummary($kebun, $masalah);
        $aiSummary = app(\App\Services\KebunSummaryService::class)->latest($kebun->kebun_id)?->summary;

        $blokCount = \App\Models\Blok::where('blok_id_kebun', $kebun->kebun_id)->count();
        $lhpCount = \App\Models\Lhp::where('lhp_id_kebun', $kebun->kebun_id)->count();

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
            'aiSummary' => $aiSummary,
            'blokCount' => $blokCount,
            'lhpCount' => $lhpCount,
            'generatedAt' => now(),
            'generatedBy' => $request->user()?->name,
        ])->setPaper('A4', 'portrait');

        $slug = str($kebun->kebun_nama)->slug('-')->toString();

        return $pdf->stream("infografis-{$slug}-{$kebun->kebun_id}.pdf");
    }

    private function buildSummary($kebun, $masalah): array
    {
        return [
            'total' => $masalah->count(),
            'open' => $masalah->where('masalah_status', 'open')->count(),
            'proses' => $masalah->where('masalah_status', 'proses')->count(),
            'selesai' => $masalah->where('masalah_status', 'selesai')->count(),
            'terakhir' => $masalah->first()?->masalah_tanggal,
            'terlama' => $masalah->last()?->masalah_tanggal,
        ];
    }

    private function aiSummary($kebun, $masalah): string
    {
        if ($masalah->isEmpty()) {
            return 'Belum ada permasalahan tercatat untuk '.$kebun->kebun_nama.'.';
        }
        $lines = $masalah->take(30)->map(fn ($m) => '- '.$m->masalah_tanggal?->format('d/m/Y').': '.$m->masalah_permasalahan.' ['.$m->masalah_status.']')->implode("\n");
        $prompt = 'Ringkaskan kebun '.$kebun->kebun_nama.' dalam Bahasa Indonesia. FORMAT WAJIB: hanya bullet points, maksimal 12 baris: "• Total: ...", "• Mendesak:" 1-3 item, "• Action:" daftar bernomor pendek. Tanpa basa-basi.'."\n".$lines;
        $apiKey = (string) config('services.openai.api_key', '');
        if ($apiKey === '') {
            $open = $masalah->whereIn('masalah_status', ['open', 'proses'])->count();
            $top = $masalah->take(3)->map(fn ($m) => $m->masalah_permasalahan)->implode('; ');

            return 'Ringkasan '.$kebun->kebun_nama.': total '.$masalah->count().' kejadian, '.$open.' belum selesai. Terbaru: '.$top.'. (Isi OPENAI_API_KEY untuk ringkasan AI penuh.)';
        }
        try {
            $baseUrl = rtrim((string) config('services.openai.base_url', 'https://api.openai.com'), '/');
            if (! str_ends_with($baseUrl, '/chat/completions')) {
                $baseUrl .= (str_ends_with($baseUrl, '/v1') ? '' : '/v1').'/chat/completions';
            }
            $res = \Illuminate\Support\Facades\Http::timeout(60)->withToken($apiKey)->acceptJson()->post($baseUrl, [
                'model' => (string) config('services.openai.model', 'gpt-4o-mini'),
                'temperature' => 0.3,
                'messages' => [
                    ['role' => 'system', 'content' => 'Kamu asisten perkebunan sawit berbahasa Indonesia. Ringkas jelas dan actionable.'],
                    ['role' => 'user', 'content' => $prompt],
                ],
            ]);
            $text = trim((string) $res->json('choices.0.message.content', ''));

            return $text !== '' ? $text : 'AI mengembalikan jawaban kosong.';
        } catch (\Throwable $e) {
            return 'Gagal memanggil AI: '.$e->getMessage();
        }
    }
}
