<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>Report BBM</title>
<style>
    body{font-family:sans-serif;font-size:10pt}
    table{border-collapse:collapse;width:100%}
    td,th{border:1px solid #333;padding:4px}
    th{background:#eee;text-align:left}
    .num{text-align:right}
</style>
</head>
<body onload="window.print()">
@php
    $judul = 'REPORT BBM';
    $filterTitle = 'Bulan: '.$bulan;
    if (request('bbm_kendaraan_user_id')) {
        $filterTitle .= ' · User: '.($userOptions[request('bbm_kendaraan_user_id')] ?? '-');
    }
    if (request('bbm_kendaraan_status')) {
        $filterTitle .= ' · '.request('bbm_kendaraan_status');
    }
    if (request('q')) {
        $filterTitle .= ' · Cari: '.request('q');
    }
@endphp
@include('partials.report-kop', ['judul' => $judul, 'filterTitle' => $filterTitle])

<h4>Rekap Jatah per Kendaraan / User</h4>
<table>
<tr><th>No</th><th>No Plat</th><th>User</th><th>Sewa/COP</th><th>Jenis</th><th class="num">Jatah (L)</th><th class="num">Terpakai (L)</th><th class="num">Sisa (L)</th></tr>
@foreach($summary as $i => $row)
<tr>
    <td>{{ $i+1 }}</td>
    <td>{{ $row['plat'] }}</td>
    <td>{{ $row['nama'] }}</td>
    <td>{{ $row['status'] ?? '-' }}</td>
    <td>{{ ucfirst($row['jenis']) }}</td>
    <td class="num">{{ $row['unlimited'] ? 'Unlimited' : number_format($row['jatah'], 0, ',', '.') }}</td>
    <td class="num">{{ number_format($row['terpakai'], 1, ',', '.') }}</td>
    <td class="num">{{ $row['unlimited'] ? '∞' : number_format($row['sisa'], 1, ',', '.') }}</td>
</tr>
@endforeach
<tr>
    <th colspan="5">TOTAL</th>
    <th class="num">{{ number_format($totalJatah, 0, ',', '.') }}</th>
    <th class="num">{{ number_format($totalTerpakai, 1, ',', '.') }}</th>
    <th class="num">{{ number_format($totalSisa, 1, ',', '.') }}</th>
</tr>
</table>

<br>
<h4>Detail Pengambilan BBM</h4>
<table>
<tr><th>No</th><th>Tanggal</th><th>No Plat</th><th>User</th><th class="num">Liter</th><th>Keterangan</th></tr>
@forelse($data as $i => $d)
<tr>
    <td>{{ $i+1 }}</td>
    <td>{{ $d->bbm_pengambilan_tanggal?->format('d/m/Y') }}</td>
    <td>{{ $d->hasKendaraan?->bbm_kendaraan_plat ?? '-' }}</td>
    <td>{{ $d->hasUser?->name ?? $d->hasKendaraan?->nama_tampil ?? '-' }}</td>
    <td class="num">{{ number_format($d->bbm_pengambilan_liter, 1, ',', '.') }}</td>
    <td>{{ $d->bbm_pengambilan_keterangan ?? '-' }}</td>
</tr>
@empty
<tr><td colspan="8" class="num">Belum ada pengambilan pada bulan ini.</td></tr>
@endforelse
</table>

@include('partials.report-footer')
</body>
</html>
