<?php

namespace App\Http\Controllers;

use App\Concerns\BbmStrukUploadTrait;
use App\Concerns\ControllerTrait;
use App\Enums\Bbm\BbmVerifikasiStatusEnum;
use App\Http\Requests\GeneralRequest;
use App\Models\BbmKendaraan;
use App\Models\BbmPengambilan;
use App\Models\User;
use Illuminate\Support\Carbon;

class BbmPengambilanController extends Controller
{
    use BbmStrukUploadTrait, ControllerTrait {
        postCreate as traitPostCreate;
        postUpdate as traitPostUpdate;
    }

    public function __construct(BbmPengambilan $model)
    {
        $this->model = $model::getModel();
        $this->relationFilters = [
            'bbm_pengambilan_kendaraan_id' => ['hasKendaraan', ['bbm_kendaraan_plat', 'bbm_kendaraan_nama']],
            'bbm_pengambilan_user_id' => ['hasUser', ['name']],
        ];
    }

    public function postCreate(GeneralRequest $request)
    {
        $struk = $this->handleStruk($request, null);
        if ($struk !== null) {
            $request->merge(['bbm_pengambilan_struk' => $struk]);
        }

        return $this->traitPostCreate($request);
    }

    public function postUpdate(GeneralRequest $request, $id)
    {
        $existing = $this->model->findOrFail($id)->bbm_pengambilan_struk;
        $struk = $this->handleStruk($request, $existing);
        if ($struk !== $existing) {
            $request->merge(['bbm_pengambilan_struk' => $struk]);
        }

        return $this->traitPostUpdate($request, $id);
    }

    protected function share($data = [])
    {
        return array_merge([
            'model' => $this->model,
            'kendaraanOptions' => BbmKendaraan::with('hasUser')->orderBy('bbm_kendaraan_plat')->get()
                ->mapWithKeys(fn ($k) => [
                    $k->bbm_kendaraan_id => trim(($k->bbm_kendaraan_plat ?: '-').' - '.$k->nama_tampil),
                ])->all(),
            'userOptions' => User::orderBy('name')->pluck('name', 'id')->all(),
            'statusOptions' => BbmVerifikasiStatusEnum::getOptions(),
            'bulanOptions' => $this->bulanOptions(),
        ], $data);
    }

    protected function baseQuery()
    {
        return $this->model->query()->with(['hasKendaraan', 'hasUser', 'hasVerifier']);
    }

    protected function getData()
    {
        $query = $this->applyFilters($this->baseQuery());

        if ($bulan = request('bulan')) {
            $query->bulan($bulan);
        }

        $this->applyDefaultOrder($query);

        return $query;
    }

    protected function applyDefaultOrder($query): void
    {
        $query->orderByDesc('bbm_pengambilan_tanggal')->orderByDesc('bbm_pengambilan_id');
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
