<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Report Permasalahan {{ request('dari') }} - {{ request('sampai') }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #111; margin: 16px; }
        h2 { margin: 0 0 2px; }
        .sub { color: #555; margin-bottom: 12px; }
        .kebun-title { background: #dbeafe; font-weight: bold; padding: 6px 8px; margin: 16px 0 0; border: 1px solid #999; border-bottom: 0; }
        table.data { border-collapse: collapse; width: 100%; }
        table.data th, table.data td { border: 1px solid #999; padding: 3px 5px; vertical-align: top; }
        table.data th { background: #eee; white-space: nowrap; }
        table.data td.num { text-align: center; white-space: nowrap; }
        .no-print { position: fixed; bottom: 16px; left: 50%; transform: translateX(-50%); display: flex; gap: 8px; background: #fff; border: 1px solid #ccc; border-radius: 999px; padding: 8px 12px; box-shadow: 0 4px 16px rgba(0,0,0,.15); }
        .no-print button, .no-print a { border: 0; border-radius: 999px; padding: 8px 16px; font-size: 13px; font-weight: bold; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
        .btn-print { background: #00236f; color: #fff; }
        .btn-copy { background: #15803d; color: #fff; }
        .btn-excel { background: #e6eeff; color: #00236f; }
        @media print { .no-print { display: none; } @page { size: landscape; } }
    </style>
</head>
<body>
    @php
        $kebunLabel = request('kebun_id') ? ($data->first()?->hasKebun?->kebun_nama ?? request('kebun_id')) : 'Semua Kebun';
        $filterTitle = 'Periode: '.(request('dari') ?: '-').' s/d '.(request('sampai') ?: '-').' • Kebun: '.$kebunLabel.' • '.$data->count().' baris';
        $grouped = $data->groupBy(fn ($r) => $r->hasKebun?->kebun_nama ?? 'Tanpa Kebun');
    @endphp
    @include('partials.report-kop', ['judul' => '', 'filterTitle' => ''])
    <div style="text-align:center;margin-bottom:12px;">
        <div style="font-size:15px;font-weight:bold;letter-spacing:.05em;">LAPORAN PERMASALAHAN KEBUN</div>
        <div style="font-size:13px;font-weight:bold;">PT AGRINAS PALMA NUSANTARA</div>
        <div style="font-size:12px;font-weight:bold;">REGIONAL IX (KALIMANTAN TENGAH 2)</div>
        <div style="font-size:11px;color:#333;margin-top:4px;">{{ $filterTitle }}</div>
    </div>

    @forelse($grouped as $kebunNama => $rows)
        <div class="kebun-title">{{ $kebunNama }} ({{ $rows->count() }} permasalahan)</div>
        <table class="data" id="reportTable">
            <thead>
                <tr>
                    <th>No</th><th>Tanggal</th><th>Permasalahan</th>
                    <th>Kondisi</th><th>Dampak</th><th>Penyebab</th><th>Action</th><th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $i => $r)
                <tr>
                    <td class="num">{{ $i + 1 }}</td>
                    <td class="num">{{ $r->masalah_tanggal?->format('d/m/Y') }}</td>
                    <td>{{ $r->masalah_permasalahan }}</td>
                    <td>{{ $r->masalah_kondisi ?? '-' }}</td>
                    <td>{{ $r->masalah_dampak ?? '-' }}</td>
                    <td>{{ $r->masalah_penyebab ?? '-' }}</td>
                    <td>{{ $r->masalah_rtl ?? '-' }}</td>
                    <td class="num">{{ $r->status_label }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @empty
        <table class="data"><tbody><tr><td style="text-align:center">Tidak ada data.</td></tr></tbody></table>
    @endforelse

    @include('partials.report-footer')

    <div class="no-print">
        <button type="button" class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
        <button type="button" class="btn-copy" onclick="copyTsv()">Salin TSV (ke Google Sheet)</button>
        <a class="btn-excel" href="{{ route('masalah-report.getExportExcel', request()->query()) }}">Export Excel</a>
    </div>

    <script>
    function copyTsv() {
        const rows = [];
        document.querySelectorAll('#reportTable tr').forEach(tr => {
            const cells = [...tr.querySelectorAll('th, td')].map(td => td.innerText.trim().replace(/\t/g, ' '));
            rows.push(cells.join('\t'));
        });
        const text = rows.join('\n');
        const done = () => alert('Berhasil disalin: ' + (rows.length - 1) + ' baris. Paste ke Google Sheet.');
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(done).catch(() => fallbackCopy(text, done));
        } else {
            fallbackCopy(text, done);
        }
    }

    function fallbackCopy(text, done) {
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        ta.setSelectionRange(0, ta.value.length);
        try {
            document.execCommand('copy');
            done();
        } catch (e) {
            alert('Gagal menyalin otomatis. Blokir tabel manual lalu Ctrl+C.');
        }
        document.body.removeChild(ta);
    }
    </script>
</body>
</html>
