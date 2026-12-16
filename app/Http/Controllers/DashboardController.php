<?php

namespace App\Http\Controllers;

use App\Charts\DashboardChart;
use App\Models\Checkin;
use App\Models\Kebun;
use App\Models\Lhp;
use App\Models\Notification;
use App\Models\Objek;
use App\Models\User;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function __invoke(DashboardChart $chart)
    {
        // Role "user": dashboard disederhanakan hanya untuk Report Check-In milik sendiri.
        if ((auth()->user()->role ?? null) === 'user') {
            return $this->checkinDashboard();
        }
        $stats = [
            'total_users' => User::count(),
            'total_notifications' => Notification::count(),
            'unread_notifications' => Notification::where('read', false)->count(),
        ];

        $recentUsers = User::latest()->limit(5)->get();

        // --- LHP Harian (report per hari) ---
        $tanggal = request()->input('tanggal', Carbon::today()->toDateString());
        try {
            $tanggalCarbon = Carbon::parse($tanggal);
        } catch (\Throwable) {
            $tanggalCarbon = Carbon::today();
            $tanggal = $tanggalCarbon->toDateString();
        }

        // Kalau tanggal yang dipilih belum ada data, pakai tanggal terakhir ada data
        if (! Lhp::whereDate('lhp_tanggal', $tanggal)->exists()) {
            $last = Lhp::orderByDesc('lhp_tanggal')->value('lhp_tanggal');
            if ($last) {
                $tanggalCarbon = Carbon::parse($last);
                $tanggal = $tanggalCarbon->toDateString();
            }
        }

        $lhpQuery = Lhp::with(['hasKebun.hasPt'])->whereDate('lhp_tanggal', $tanggal);

        $lhpStats = [
            'tanggal' => $tanggalCarbon->copy()->locale('id')->isoFormat('dddd, D MMMM Y'),
            'tanggal_raw' => $tanggal,
            'produksi_panen' => (float) (clone $lhpQuery)->sum('lhp_produksi_panen_kg'),
            'produksi_kirim' => (float) (clone $lhpQuery)->sum('lhp_produksi_kirim_kg'),
            'janjang_panen' => (int) (clone $lhpQuery)->sum('lhp_janjang_panen'),
            'janjang_kirim' => (int) (clone $lhpQuery)->sum('lhp_janjang_kirim'),
            'kebun_lapor' => (clone $lhpQuery)->count(),
            'total_kebun' => Kebun::count(),
            'luas_panen' => (float) (clone $lhpQuery)->sum('lhp_luas_panen'),
            'tk_hk' => (float) (clone $lhpQuery)->sum('lhp_tk_hk'),
        ];

        $lhpPerKebun = (clone $lhpQuery)->orderByDesc('lhp_produksi_kirim_kg')->get();
        $lhpRecent = Lhp::with(['hasKebun.hasPt'])->orderByDesc('lhp_tanggal')->orderByDesc('lhp_id')->limit(10)->get();

        // --- Peta kebun (sama seperti halaman Kebun Sawit) ---
        // Polygon versi ringan khusus tampilan (verifikasi tetap pakai data penuh).
        $kebunMap = Kebun::with('hasPt')
            ->withCount(['hasMasalah as has_masalah_aktif_count' => fn ($q) => $q->where('masalah_status', '!=', 'selesai')])
            ->get()
            ->map(fn ($row) => [
                'id' => $row->kebun_id,
                'nama' => $row->kebun_nama,
                'luas' => $row->kebun_luas_ha,
                'masalah' => (int) ($row->has_masalah_aktif_count ?? 0),
                'lat' => $row->kebun_lat,
                'lng' => $row->kebun_lng,
                'polygon' => \App\Services\UtmConverter::displayPolygon($row->kebun_polygon),
            ]);
        $objekMap = Objek::select('objek_nama', 'objek_jenis', 'objek_lat', 'objek_lng')->get();

        return view('dashboard', compact('stats', 'recentUsers', 'lhpStats', 'lhpPerKebun', 'lhpRecent', 'kebunMap', 'objekMap'))
            ->with('userChart', $chart->userRegistrations())
            ->with('notifChart', $chart->notificationStats());
    }

    /** Dashboard ringkas untuk role user: hanya ringkasan check-in milik sendiri. */
    private function checkinDashboard()
    {
        $uid = auth()->id();
        $today = Carbon::today()->toDateString();
        $monthStart = Carbon::today()->startOfMonth()->toDateString();
        $target = max(1, (int) config('absensi.daily_target', 3));

        $base = Checkin::where('user_id', $uid);
        $todayCount = (clone $base)->whereDate('created_at', $today)->count();
        $todayValid = (clone $base)->whereDate('created_at', $today)->where('status', 'valid')->count();
        $monthValid = (clone $base)->where('status', 'valid')->whereDate('created_at', '>=', $monthStart)->count();
        $monthTotal = (clone $base)->whereDate('created_at', '>=', $monthStart)->count();
        $recent = (clone $base)->latest('created_at')->limit(10)->get();

        // Kehadiran per hari bulan ini (valid saja, akhir pekan dikecualikan).
        $perHari = (clone $base)->where('status', 'valid')
            ->whereDate('created_at', '>=', $monthStart)
            ->selectRaw('DATE(created_at) as d, COUNT(*) as c')
            ->groupBy(\Illuminate\Support\Facades\DB::raw('DATE(created_at)'))
            ->pluck('c', 'd')
            ->reject(fn ($c, $d) => Carbon::parse($d)->isWeekend());
        $hariHadir = $perHari->count();
        $hariPenuh = $perHari->filter(fn ($c) => (int) $c >= $target)->count();

        return view('dashboard-checkin', [
            'today' => $today,
            'todayCount' => $todayCount,
            'todayValid' => $todayValid,
            'monthValid' => $monthValid,
            'monthTotal' => $monthTotal,
            'hariHadir' => $hariHadir,
            'hariPenuh' => $hariPenuh,
            'target' => $target,
            'recent' => $recent,
        ]);
    }
}
