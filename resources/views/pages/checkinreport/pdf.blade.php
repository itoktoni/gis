<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Report Absen</title>
    <style>
        @page { margin: 110px 25px 75px; }
        body { font-family: DejaVu Sans, Arial, Helvetica, sans-serif; font-size: 9px; color: #111; margin: 0; }
        h4 { font-size: 11px; margin: 12px 0 6px; }
        table.data { border-collapse: collapse; width: 100%; }
        table.data th, table.data td { border: 1px solid #999; padding: 3px 5px; text-align: left; }
        table.data th { background: #eee; font-weight: bold; }
        table.data td.n, table.data th.n { text-align: center; }
        table.data img.foto { width: 60px; }
    </style>
</head>
<body>
    @include('partials.report-kop', ['kop' => $kop ?? null, 'judul' => $judulReport ?? 'REPORT ABSEN', 'filterTitle' => ($filterTitle ?? '').' • '.count($summary ?? []).' karyawan / '.(is_countable($data ?? null) ? count($data) : 0).' baris', 'pdf' => true])

    <h4>Summary per Karyawan</h4>
    <table class="data">
        <thead><tr><th class="n">No</th><th>Karyawan</th><th class="n">Total</th><th class="n">Checkin</th><th class="n">Kunjungan</th><th class="n">Valid</th><th class="n">Luar Jangkauan</th><th class="n">Tidak Valid</th><th class="n">Hari Hadir</th><th class="n">Hari Penuh</th><th class="n">% Valid</th></tr></thead>
        <tbody>
            @forelse($summary ?? [] as $i => $row)
            <tr><td class="n">{{ $i + 1 }}</td><td>{{ $row['nama'] }}</td><td class="n">{{ $row['total'] }}</td><td class="n">{{ $row['checkin'] }}</td><td class="n">{{ $row['kunjungan'] }}</td><td class="n">{{ $row['valid'] }}</td><td class="n">{{ $row['invalid'] }}</td><td class="n">{{ $row['fake'] }}</td><td class="n">{{ $row['hari_hadir'] }}</td><td class="n">{{ $row['hari_penuh'] ?? '-' }}</td><td class="n">{{ $row['persen_valid'] }}%</td></tr>
            @empty
            <tr><td colspan="11" style="text-align:center">Tidak ada data.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h4>Detail Check-In</h4>
    <table class="data">
        <thead><tr><th class="n">No</th><th class="n">Foto</th><th class="n">Tanggal</th><th>Karyawan</th><th class="n">Jenis</th><th>Titik</th><th>Distrik</th><th>Kebun</th><th class="n">Status</th><th class="n">Selisih</th><th>Alamat</th><th>Keterangan</th></tr></thead>
        <tbody>
            @forelse($data as $i => $table)
            @php $fotoSrc = ($fotos ?? [])[$table->getKey()] ?? null; @endphp
            <tr><td class="n">{{ $i + 1 }}</td><td class="n">@if($fotoSrc)<img class="foto" src="{{ $fotoSrc }}" />@else - @endif</td><td class="n">{{ $table->created_at?->format('Y-m-d H:i') }}</td><td>{{ $table->hasUser?->name }}</td><td class="n">{{ $table->kunjungan_id ? 'Kunjungan' : 'Checkin' }}</td><td>{{ $table->hasKunjungan?->kunjungan_nama ?? '-' }}</td><td>{{ $table->hasDistrik?->distrik_nama ?? '-' }}</td><td>{{ $table->hasKebun?->kebun_nama ?? $table->kebun_nama ?? '-' }}</td><td class="n">{{ $table->status }}</td><td class="n">{{ formatJarak($table->selisih_radius_m, true) }}</td><td>{{ $table->address }}</td><td>{{ $table->checkin_keterangan ?? '-' }}</td></tr>
            @empty
            <tr><td colspan="12" style="text-align:center">Tidak ada data.</td></tr>
            @endforelse
        </tbody>
    </table>

    @include('partials.report-footer', ['footer' => $footer ?? null, 'pdf' => true])
</body>
</html>
