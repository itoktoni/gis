<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>Report Absen</title>
<style>body{font-family:sans-serif;font-size:10pt}table.data{border-collapse:collapse;width:100%}table.data td,table.data th{border:1px solid #333;padding:4px}table.data td.n,table.data th.n{text-align:center}h3,h4{margin:12px 0 6px}img.foto{width:80px;height:auto;display:block;margin:0 auto}</style>
</head>
<body onload="window.print()">
@php
    $judul = 'REPORT ABSEN';
    $targetInfo = 'Target '.config('absensi.daily_target', 3).'x/hari kerja (Sabtu/Minggu tidak dihitung)';
    $filterTitle = (request('from') ? 'Periode: '.request('from').' s/d '.request('to') : 'Semua Data (200 terbaru)').' • '.$targetInfo;
@endphp
@include('partials.report-kop', ['judul' => $judul, 'filterTitle' => $filterTitle])
<h4>Summary per Karyawan</h4>
<table class="data">
<tr><th class="n">No</th><th>Karyawan</th><th class="n">Total</th><th class="n">Checkin</th><th class="n">Kunjungan</th><th class="n">Valid</th><th class="n">Luar Jangkauan</th><th class="n">Palsu</th><th class="n">Hari Hadir</th><th class="n">Hari Penuh</th><th class="n">% Valid</th></tr>
@foreach($summary as $i => $row)
<tr><td class="n">{{ $i+1 }}</td><td>{{ $row['nama'] }}</td><td class="n">{{ $row['total'] }}</td><td class="n">{{ $row['checkin'] }}</td><td class="n">{{ $row['kunjungan'] }}</td><td class="n">{{ $row['valid'] }}</td><td class="n">{{ $row['invalid'] }}</td><td class="n">{{ $row['fake'] }}</td><td class="n">{{ $row['hari_hadir'] }}</td><td class="n">{{ $row['hari_penuh'] ?? '-' }}</td><td class="n">{{ $row['persen_valid'] }}%</td></tr>
@endforeach
</table>
<br>
<h4>Detail Check-In</h4>
<table class="data">
<tr><th class="n">No</th><th class="n">Foto</th><th class="n">Tanggal</th><th>Karyawan</th><th class="n">Jenis</th><th>Titik</th><th>Distrik</th><th>Kebun</th><th class="n">Status</th><th class="n">Selisih</th><th>Alamat</th><th>Keterangan</th></tr>
@foreach($data as $i => $table)
<tr><td class="n">{{ $i+1 }}</td><td class="n">@if($table->photo_path)<img class="foto" src="{{ Storage::url($table->photo_path) }}" alt="foto check-in" />@else - @endif</td><td class="n">{{ $table->created_at?->format('Y-m-d H:i') }}</td><td>{{ $table->hasUser?->name }}</td><td class="n">{{ $table->kunjungan_id ? 'Kunjungan' : 'Checkin' }}</td><td>{{ $table->hasKunjungan?->kunjungan_nama ?? '-' }}</td><td>{{ $table->hasDistrik?->distrik_nama ?? '-' }}</td><td>{{ $table->hasKebun?->kebun_nama ?? $table->kebun_nama ?? '-' }}</td><td class="n">{{ $table->status }}</td><td class="n">{{ formatJarak($table->selisih_radius_m, true) }}</td><td>{{ $table->address }}</td><td>{{ $table->checkin_keterangan ?? '-' }}</td></tr>
@endforeach
</table>

@include('partials.report-footer')
</body>
</html>
