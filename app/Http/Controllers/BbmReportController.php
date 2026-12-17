<?php

namespace App\Http\Controllers;

use App\Concerns\ControllerTrait;
use App\Enums\Bbm\BbmSewaEnum;
use App\Http\Requests\GeneralRequest;
use App\Models\BbmKendaraan;
use App\Models\BbmPengambilan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Report BBM: rekap jatah bulanan per kendaraan + detail pengambilan. */
class BbmReportController extends Controller
{
    use ControllerTrait;

    public $model;

    public function __construct(BbmKendaraan $model)
    {
        $this->model = $model::getModel();
    }

    public function getTable(GeneralRequest $request)
    {
        return $this->views($this->template(), $this->share());
    }

    public function getPrint(Request $request)
    {
        set_time_limit(0);
        $bulan = $this->bulan($request);
        $kendaraans = $this->kendaraanQuery($request)->orderBy('bbm_kendaraan_plat')->get();
        $ids = $kendaraans->pluck('bbm_kendaraan_id');
        $details = $this->detailQuery($request, $ids, $bulan)
            ->orderBy('bbm_pengambilan_tanggal')->orderBy('bbm_pengambilan_id')->get();

        $summary = $kendaraans->map(function (BbmKendaraan $k) use ($bulan, $details) {
            $terpakai = $k->terpakaiBulan($bulan);
            $jatah = $k->jatah_bulanan;
            $unlimited = (bool) $k->bbm_kendaraan_unlimited;

            return [
                'plat' => $k->bbm_kendaraan_plat,
                'nama' => $k->nama_tampil,
                'status' => $k->bbm_kendaraan_status,
                'jenis' => $k->bbm_kendaraan_jenis,
                'unlimited' => $unlimited,
                'jatah' => $unlimited ? null : (float) $jatah,
                'terpakai' => $terpakai,
                'sisa' => $unlimited ? null : max(0, (float) $jatah - $terpakai),
            ];
        });

        return $this->views($this->template(), array_merge($this->share(), [
            'bulan' => $bulan,
            'summary' => $summary,
            'data' => $details,
            'totalJatah' => $summary->where('unlimited', false)->sum('jatah'),
            'totalTerpakai' => $summary->sum('terpakai'),
            'totalSisa' => $summary->where('unlimited', false)->sum('sisa'),
        ]));
    }

    public function getExportExcel(Request $request)
    {
        set_time_limit(0);
        $bulan = $this->bulan($request);
        $kendaraans = $this->kendaraanQuery($request)->orderBy('bbm_kendaraan_plat')->get();
        $ids = $kendaraans->pluck('bbm_kendaraan_id');
        $details = $this->detailQuery($request, $ids, $bulan)
            ->orderBy('bbm_pengambilan_tanggal')->orderBy('bbm_pengambilan_id')->get();
        $filename = 'report-bbm-'.str_replace('-', '', $bulan).'-'.now()->format('His').'.xls';

        return response()->streamDownload(function () use ($kendaraans, $details, $bulan) {
            echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel">';
            echo '<head><meta charset="UTF-8"></head><body>';
            echo '<h3>REPORT BBM — '.e($bulan).'</h3>';

            echo '<h4>Rekap Jatah</h4>';
            echo '<table border="1"><thead><tr>'
                .'<th>No</th><th>No Plat</th><th>User</th><th>Sewa/COP</th><th>Jenis</th>'
                .'<th>Jatah (L)</th><th>Terpakai (L)</th><th>Sisa (L)</th>'
                .'</tr></thead><tbody>';
            $no = 0;
            foreach ($kendaraans as $k) {
                $no++;
                $terpakai = $k->terpakaiBulan($bulan);
                $jatah = $k->jatah_bulanan;
                $unlimited = (bool) $k->bbm_kendaraan_unlimited;
                $jatahCell = $unlimited ? 'Unlimited' : (string) (float) $jatah;
                $sisaCell = $unlimited ? '∞' : (string) max(0, (float) $jatah - $terpakai);
                echo '<tr><td>'.$no.'</td>'
                    .'<td>'.e($k->bbm_kendaraan_plat).'</td>'
                    .'<td>'.e($k->nama_tampil).'</td>'
                    .'<td>'.e($k->bbm_kendaraan_status ?? '-').'</td>'
                    .'<td>'.e(ucfirst($k->bbm_kendaraan_jenis)).'</td>'
                    .'<td>'.e($jatahCell).'</td><td>'.$terpakai.'</td>'
                    .'<td>'.e($sisaCell).'</td></tr>';
            }
            echo '</tbody></table><br>';

            echo '<h4>Detail Pengambilan</h4>';
            echo '<table border="1"><thead><tr>'
                .'<th>No</th><th>Tanggal</th><th>No Plat</th><th>User</th><th>Liter</th>'
                .'<th>Keterangan</th>'
                .'</tr></thead><tbody>';
            $no = 0;
            foreach ($details as $d) {
                $no++;
                echo '<tr><td>'.$no.'</td>'
                    .'<td>'.e($d->bbm_pengambilan_tanggal?->format('Y-m-d')).'</td>'
                    .'<td>'.e($d->hasKendaraan?->bbm_kendaraan_plat ?? '-').'</td>'
                    .'<td>'.e($d->hasUser?->name ?? $d->hasKendaraan?->nama_tampil ?? '-').'</td>'
                    .'<td>'.$d->bbm_pengambilan_liter.'</td>'
                    .'<td>'.e($d->bbm_pengambilan_keterangan ?? '-').'</td></tr>';
            }
            echo '</tbody></table></body></html>';
            flush();
        }, $filename, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    protected function share($data = [])
    {
        Carbon::setLocale('id');
        $bulanOptions = [];
        for ($i = 0; $i < 12; $i++) {
            $d = now()->startOfMonth()->subMonths($i);
            $bulanOptions[$d->format('Y-m')] = $d->translatedFormat('F Y');
        }

        return array_merge([
            'model' => $this->model,
            'bulanOptions' => $bulanOptions,
            'userOptions' => User::orderBy('name')->pluck('name', 'id')->all(),
            'statusOptions' => BbmSewaEnum::getOptions(),
        ], $data);
    }

    private function bulan(Request $request): string
    {
        $bulan = (string) $request->input('bulan', now()->format('Y-m'));

        return preg_match('/^\d{4}-\d{2}$/', $bulan) ? $bulan : now()->format('Y-m');
    }

    private function kendaraanQuery(Request $request)
    {
        $query = BbmKendaraan::query();

        if ($request->filled('bbm_kendaraan_user_id')) {
            $query->where('bbm_kendaraan_user_id', $request->input('bbm_kendaraan_user_id'));
        }
        if ($request->filled('bbm_kendaraan_status')) {
            $query->where('bbm_kendaraan_status', $request->input('bbm_kendaraan_status'));
        }
        if ($q = trim((string) $request->input('q', ''))) {
            $s = '%'.$q.'%';
            $query->where(function ($w) use ($s) {
                $w->where('bbm_kendaraan_plat', 'like', $s)
                    ->orWhere('bbm_kendaraan_nama', 'like', $s)
                    ->orWhereHas('hasUser', fn ($u) => $u->where('name', 'like', $s));
            });
        }

        return $query;
    }

    private function detailQuery(Request $request, $ids, string $bulan)
    {
        return BbmPengambilan::with(['hasKendaraan', 'hasUser'])
            ->bulan($bulan)
            ->whereIn('bbm_pengambilan_kendaraan_id', $ids);
    }
}
