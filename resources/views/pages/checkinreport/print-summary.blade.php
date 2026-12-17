<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Summary Absen</title>
<style>
    @page { size: landscape; margin: 35px 25px; }
    body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9pt; color: #111; }
    table.data { border-collapse: collapse; width: 100%; }
    table.data th, table.data td { border: 1px solid #333; padding: 4px 5px; }
    table.data th { background: #f0f0f0; }
    td.n, th.n { text-align: center; }
</style>
</head>
<body onload="window.print()">
@include('partials.report-kop', ['judul' => $judul, 'filterTitle' => $filterTitle, 'kop' => $kop ?? null, 'pdf' => false])

<table class="data">
    <tr>
        <th class="n">No</th>
        <th>Karyawan</th>
        <th>Email</th>
        <th class="n">Total</th>
        <th class="n">Checkin</th>
        <th class="n">Kunjungan</th>
        <th class="n">Valid</th>
        <th class="n">Luar Jangkauan</th>
        <th class="n">Tidak Valid</th>
        <th class="n">Hari Hadir</th>
        <th class="n">% Valid</th>
    </tr>
    @forelse($summary as $i => $row)
    <tr>
        <td class="n">{{ $i + 1 }}</td>
        <td>{{ $row['nama'] }}</td>
        <td>{{ $row['email'] }}</td>
        <td class="n">{{ $row['total'] }}</td>
        <td class="n">{{ $row['checkin'] }}</td>
        <td class="n">{{ $row['kunjungan'] }}</td>
        <td class="n">{{ $row['valid'] }}</td>
        <td class="n">{{ $row['invalid'] }}</td>
        <td class="n">{{ $row['fake'] }}</td>
        <td class="n">{{ $row['hari_hadir'] }}</td>
        <td class="n">{{ $row['persen_valid'] }}%</td>
    </tr>
    @empty
    <tr><td colspan="11" class="n">Tidak ada data pada periode ini.</td></tr>
    @endforelse
    <tr>
        <th colspan="3" class="n">TOTAL</th>
        <th class="n">{{ collect($summary)->sum('total') }}</th>
        <th class="n">{{ collect($summary)->sum('checkin') }}</th>
        <th class="n">{{ collect($summary)->sum('kunjungan') }}</th>
        <th class="n">{{ collect($summary)->sum('valid') }}</th>
        <th class="n">{{ collect($summary)->sum('invalid') }}</th>
        <th class="n">{{ collect($summary)->sum('fake') }}</th>
        <th class="n">-</th>
        <th class="n">-</th>
    </tr>
</table>

@include('partials.report-footer')
</body>
</html>
