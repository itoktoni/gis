<?php

namespace App\Http\Controllers;

use App\Concerns\ControllerTrait;
use App\Enums\Bbm\BbmJenisEnum;
use App\Enums\Bbm\BbmSewaEnum;
use App\Models\BbmKendaraan;
use App\Models\User;

class BbmKendaraanController extends Controller
{
    use ControllerTrait;

    public function __construct(BbmKendaraan $model)
    {
        $this->model = $model::getModel();
        $this->relationFilters = [
            'bbm_kendaraan_user_id' => ['hasUser', ['name', 'bbm_kendaraan_nama']],
        ];
    }

    protected function share($data = [])
    {
        return array_merge([
            'model' => $this->model,
            'jenisOptions' => BbmJenisEnum::getOptions(),
            'statusOptions' => BbmSewaEnum::getOptions(),
            'userOptions' => User::orderBy('name')->pluck('name', 'id')->all(),
        ], $data);
    }

    protected function baseQuery()
    {
        return $this->model->query()->with('hasUser');
    }

    protected function applyDefaultOrder($query): void
    {
        $query->orderBy('bbm_kendaraan_plat');
    }
}
