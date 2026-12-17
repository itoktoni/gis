<?php

namespace App\Http\Controllers;

use App\Concerns\ControllerTrait;
use App\Http\Requests\GeneralRequest;
use App\Models\BbmKendaraan;
use Illuminate\Support\Carbon;

/** Jatah BBM bulanan per kendaraan (melekat ke user), lengkap dengan realisasi & sisa. */
class BbmJatahController extends Controller
{
    use ControllerTrait;

    public $model;

    public function __construct(BbmKendaraan $model)
    {
        $this->model = $model::getModel();
        $this->relationFilters = [
            'bbm_kendaraan_user_id' => ['hasUser', ['name', 'bbm_kendaraan_nama']],
        ];
    }

    public function getTable(GeneralRequest $request)
    {
        $bulan = (string) $request->input('bulan', now()->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            $bulan = now()->format('Y-m');
        }

        $query = $this->applyFilters($this->baseQuery());
        $this->applyDefaultOrder($query);

        // Rekap dihitung dari seluruh hasil filter (bukan hanya halaman ini).
        $all = (clone $query)->get();
        $data = $query->cursorPaginate($request->input('per_page', 25))->withQueryString();

        return view('pages.bbm-jatah.table', [
            'model' => $this->model,
            'data' => $data,
            'fields' => $this->getFields(),
            'bulan' => $bulan,
            'bulanOptions' => $this->bulanOptions(),
            'totalJatah' => $all->reject(fn ($k) => $k->bbm_kendaraan_unlimited)->sum(fn ($k) => $k->jatah_bulanan),
            'totalTerpakai' => $all->sum(fn ($k) => $k->terpakaiBulan($bulan)),
            'totalSisa' => $all->reject(fn ($k) => $k->bbm_kendaraan_unlimited)->sum(fn ($k) => $k->sisaBulan($bulan)),
        ]);
    }

    protected function baseQuery()
    {
        return $this->model->query()->with('hasUser');
    }

    protected function applyDefaultOrder($query): void
    {
        $query->orderBy('bbm_kendaraan_plat');
    }

    private function bulanOptions(): array
    {
        Carbon::setLocale('id');
        $out = [];
        for ($i = 0; $i < 12; $i++) {
            $d = now()->startOfMonth()->subMonths($i);
            $out[$d->format('Y-m')] = $d->translatedFormat('F Y');
        }

        return $out;
    }
}
