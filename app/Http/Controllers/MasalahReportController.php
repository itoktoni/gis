<?php

namespace App\Http\Controllers;

use App\Concerns\ControllerTrait;
use App\Http\Requests\GeneralRequest;
use App\Models\Masalah;
use Illuminate\Http\Request;

class MasalahReportController extends Controller
{
    use ControllerTrait;

    public $model = null;

    public function getTable(GeneralRequest $request)
    {
        return $this->views($this->template(), $this->share());
    }

    public function getPrint(Request $request)
    {
        set_time_limit(0);

        $query = $this->baseQuery($request);

        $threshold = (int) env('REPORT_CHUNK', 10000);
        if ($threshold > 0 && (clone $query)->count() > $threshold) {
            return $this->getExportExcel($request);
        }

        $data = (clone $query)->orderBy('masalah_tanggal')->orderBy('masalah_id_kebun')->get();

        return $this->views($this->template(), array_merge($this->share(), [
            'data' => $data,
        ]));
    }

    public function getExportExcel(Request $request)
    {
        set_time_limit(0);

        $filename = 'report-permasalahan-'.now()->format('Ymd-His').'.xls';

        return response()->streamDownload(function () use ($request) {
            echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel">';
            echo '<head><meta charset="UTF-8"></head><body>';
            echo '<table><tr><td colspan="8"><b>LAPORAN PERMASALAHAN KEBUN</b></td></tr>';
            echo '<tr><td colspan="8"><b>PT AGRINAS PALMA NUSANTARA</b></td></tr>';
            echo '<tr><td colspan="8"><b>REGIONAL IX (KALIMANTAN TENGAH 2)</b></td></tr>';
            echo '<tr><td colspan="8"><b>PERIODE : '.e($request->input('dari') ?: '-').' s/d '.e($request->input('sampai') ?: '-').'</b></td></tr></table><br>';
            echo '<table border="1"><thead><tr>'
                .'<th>No</th><th>Tanggal</th><th>Kebun</th><th>Permasalahan</th>'
                .'<th>Kondisi</th><th>Dampak</th><th>Penyebab</th><th>Action</th><th>Status</th>'
                .'</tr></thead><tbody>';

            $no = 0;
            $this->baseQuery($request)
                ->orderBy('masalah_tanggal')
                ->orderBy('masalah_id_kebun')
                ->chunk(1000, function ($rows) use (&$no) {
                    foreach ($rows as $table) {
                        $no++;
                        echo '<tr><td>'.$no.'</td>'
                            .'<td>'.e($table->masalah_tanggal?->format('Y-m-d')).'</td>'
                            .'<td>'.e($table->hasKebun?->kebun_nama ?? '-').'</td>'
                            .'<td>'.e($table->masalah_permasalahan ?? '-').'</td>'
                            .'<td>'.e($table->masalah_kondisi ?? '-').'</td>'
                            .'<td>'.e($table->masalah_dampak ?? '-').'</td>'
                            .'<td>'.e($table->masalah_penyebab ?? '-').'</td>'
                            .'<td>'.e($table->masalah_rtl ?? '-').'</td>'
                            .'<td>'.e($table->status_label ?? $table->masalah_status).'</td></tr>';
                    }
                    flush();
                });

            echo '</tbody></table></body></html>';
        }, $filename, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    protected function share($data = [])
    {
        return array_merge([
            'kebunOptions' => kebunOptions(),
            'statusOptions' => Masalah::statusOptions(),
        ], $data);
    }

    private function baseQuery(Request $request)
    {
        $query = scopeKebun(Masalah::with(['hasKebun.hasPt']), 'masalah_id_kebun');

        if ($request->filled('dari')) {
            $query->whereDate('masalah_tanggal', '>=', $request->input('dari'));
        }
        if ($request->filled('sampai')) {
            $query->whereDate('masalah_tanggal', '<=', $request->input('sampai'));
        }
        if ($request->filled('kebun_id')) {
            $query->where('masalah_id_kebun', $request->input('kebun_id'));
        }
        if ($request->filled('masalah_status')) {
            $query->where('masalah_status', $request->input('masalah_status'));
        }

        return $query;
    }
}
