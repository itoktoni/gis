<?php

namespace App\Http\Controllers;

use App\Concerns\ControllerTrait;
use App\Models\Agenda;

class AgendaController extends Controller
{
    use ControllerTrait;

    public function __construct(Agenda $model)
    {
        $this->model = $model::getModel();
    }

    protected function baseQuery()
    {
        return $this->model->orderBy('agenda_urutan')->orderBy('agenda_tanggal');
    }
}
