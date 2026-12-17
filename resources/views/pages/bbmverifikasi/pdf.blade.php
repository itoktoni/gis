<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Bukti Pengambilan BBM #{{ $record->bbm_pengambilan_id }}</title>
<style>
    @page { margin: 45px 35px; }
    body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #111; }
    h2 { text-align: center; font-size: 15px; margin: 0 0 4px; text-decoration: underline; }
    .sub { text-align: center; margin-bottom: 18px; font-size: 10px; }
    table { border-collapse: collapse; width: 100%; margin-bottom: 12px; }
    td, th { border: 1px solid #333; padding: 6px 8px; vertical-align: top; }
    th.lbl { width: 180px; background: #f0f0f0; text-align: left; }
    .num { text-align: right; }
    .qr { text-align: center; margin-top: 10px; }
    .qr img { width: 90px; height: 90px; }
    .ttd { margin-top: 28px; width: 100%; }
    .ttd td { border: 0; vertical-align: bottom; padding: 0 8px; }
    .garis { border-bottom: 1px solid #333; height: 45px; }
    .small { font-size: 9px; color: #444; }
</style>
</head>
<body>
<h2>BUKTI PENGAMBILAN BBM</h2>
<div class="sub">Nomor: BBM-{{ $record->bbm_pengambilan_id }} · Regional IX Kalteng 2</div>

<table>
    <tr><th class="lbl">Tanggal Pengambilan</th><td>{{ $record->bbm_pengambilan_tanggal?->format('d/m/Y') }}</td></tr>
    <tr><th class="lbl">No Plat Kendaraan</th><td>{{ $record->hasKendaraan?->bbm_kendaraan_plat ?? '-' }}</td></tr>
    <tr><th class="lbl">Nama User</th><td>{{ $record->hasUser?->name ?? $record->hasKendaraan?->nama_tampil ?? '-' }}</td></tr>
    <tr><th class="lbl">Jumlah BBM</th><td>{{ $record->bbm_pengambilan_liter }} liter</td></tr>
    <tr><th class="lbl">Keterangan</th><td>{{ $record->bbm_pengambilan_keterangan ?: '-' }}</td></tr>
    <tr><th class="lbl">Status Verifikasi</th><td>{{ $record->status_label }}</td></tr>
    <tr><th class="lbl">Struk Asli Diterima</th><td>{{ $record->bbm_pengambilan_struk_diterima ? 'Ya' : 'Tidak' }}</td></tr>
    <tr><th class="lbl">Catatan SDM</th><td>{{ $record->bbm_pengambilan_catatan ?: '-' }}</td></tr>
</table>

<table class="ttd">
    <tr>
        <td style="width:55%">
            <div>Mengetahui,</div>
            <div style="margin-top:6px">Petugas / Pemakai</div>
            <div class="garis"></div>
            <div>{{ $record->hasUser?->name ?? '-' }}</div>
            <div class="small">Tanda tangan basah</div>
        </td>
        <td style="width:45%">
            <div>Pangkalan Bun, {{ $record->bbm_pengambilan_verified_at?->format('d/m/Y') ?? now()->format('d/m/Y') }}</div>
            <div style="margin-top:6px">Verified by SDM</div>
            <div class="garis"></div>
            <div><strong>{{ $verifier->name }}</strong></div>
            <div class="small">{{ $verifier->jabatan ?: $verifier->role }}</div>
            <div class="small">Tanda tangan basah</div>
        </td>
    </tr>
</table>

<div class="qr">
    <img src="data:image/png;base64,{{ $qrBase64 }}" alt="QR Tanda Tangan Digital"><br>
    <span class="small">Dokumen ini ditandatangani secara digital oleh {{ $verifier->name }}.</span><br>
    <span class="small">Validasi: {{ $validateUrl }}</span>
</div>
</body>
</html>
