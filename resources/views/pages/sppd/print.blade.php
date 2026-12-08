<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>SPPD {{ $sppd->sppd_nomor }}</title>
    <style>
        @page { margin: 110px 30px 75px; }
        body { font-family: DejaVu Sans, Arial, Helvetica, sans-serif; font-size: 11px; color: #111; margin: 0; }
        h3.judul { text-align: center; font-size: 14px; margin: 0 0 2px; text-decoration: underline; }
        .nomor { text-align: center; margin-bottom: 12px; }
        table.surat { border-collapse: collapse; width: 100%; margin-bottom: 10px; }
        table.surat td { border: 1px solid #333; padding: 5px 8px; vertical-align: top; }
        table.surat td.no { width: 22px; text-align: center; }
        table.surat td.lbl { width: 200px; }
        table.ttd { width: 100%; margin-top: 18px; border-collapse: collapse; }
        table.ttd td { vertical-align: top; }
        .lampiran-head { text-align: right; font-size: 11px; margin-bottom: 10px; }
        .page-break { page-break-before: always; }
        .rp { white-space: nowrap; }
    </style>
</head>
<body>
@php
    $id = fn ($d) => $d ? \Carbon\Carbon::parse($d)->locale('id')->isoFormat('dddd, D MMMM Y') : '-';
    $tglId = fn ($d) => $d ? \Carbon\Carbon::parse($d)->locale('id')->isoFormat('D MMMM Y') : '-';
    $rp = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');
    $pejabatNama = \App\Models\User::find($sppd->sppd_pejabat)?->name ?? $sppd->sppd_pejabat ?? '-';
    $ttdNama = \App\Models\User::find($sppd->sppd_penandatangan)?->name ?? $sppd->sppd_penandatangan ?? config('sppd.penandatangan_nama', 'Darmansyah Siregar');
    $ttdJabatan = $sppd->sppd_jabatan_ttd ?: config('sppd.penandatangan_jabatan', 'Chief Region Officer Regional IX Kalteng 2');
    $tempatKeluar = $sppd->sppd_tempat_keluar ?: 'Pangkalan Bun';
    $isPdf = $pdf ?? false;
@endphp

@include('partials.report-kop', [
    'kop' => $kop ?? null,
    'judul' => 'SURAT PERINTAH PERJALANAN DINAS',
    'filterTitle' => '',
    'pdf' => $isPdf,
])
<div class="nomor">Nomor : {{ $sppd->sppd_nomor }}@if($sppd->sppd_revisi_no > 0)/R{{ $sppd->sppd_revisi_no }}@endif</div>

<table class="surat">
    <tr>
        <td class="no">1</td><td class="lbl">Pejabat yang memberi perintah</td>
        <td>{{ $pejabatNama }}</td>
    </tr>
    <tr>
        <td class="no">2</td><td class="lbl">Pegawai yang diperintah</td>
        <td>
            @foreach($list as $i => $p)
            {{ $i + 1 }}.&nbsp;&nbsp;{{ $p->hasUser?->name }}<br>
            @endforeach
        </td>
    </tr>
    <tr>
        <td class="no">3</td><td class="lbl">Jabatan Pegawai yang diperintah</td>
        <td>
            @foreach($list as $i => $p)
            {{ $i + 1 }}.&nbsp;&nbsp;{{ $p->hasUser?->jabatan ?: '-' }}<br>
            @endforeach
        </td>
    </tr>
    <tr>
        <td class="no">4</td><td class="lbl">Maksud dan Tujuan Perjalanan Dinas</td>
        <td>{!! $sppd->sppd_maksud !!}</td>
    </tr>
    <tr>
        <td class="no">5</td><td class="lbl">Tempat Tujuan</td>
        <td>{!! nl2br(e($sppd->sppd_tempat_tujuan)) !!}</td>
    </tr>
    <tr>
        <td class="no">6</td>
        <td class="lbl">a.&nbsp;&nbsp;Lamanya Perjalanan Dinas<br>b.&nbsp;&nbsp;Tanggal Berangkat<br>c.&nbsp;&nbsp;Tanggal Kembali</td>
        <td>
            @php
                $b = $list->first();
                [$eb, $ek] = $b ? $b->tanggalEfektif() : [null, null];
                $hari = $b ? $b->hariEfektif() : (int) $sppd->sppd_lama_hari;
            @endphp
            a.&nbsp;&nbsp;{{ $hari }} hari<br>
            b.&nbsp;&nbsp;{{ $id($eb ?? $sppd->sppd_tgl_berangkat) }}<br>
            c.&nbsp;&nbsp;{{ $id($ek ?? $sppd->sppd_tgl_kembali) }}
        </td>
    </tr>
</table>

<table class="ttd">
    <tr>
        <td style="width:50%"></td>
        <td style="width:50%;text-align:center;vertical-align:middle;">
            {{ $tempatKeluar }}, {{ $tglId($sppd->sppd_tanggal) }}<br>
            PT Agrinas Palma Nusantara<br><br><br><br><br>
            <strong><u>{{ $ttdNama }}</u></strong><br>
            <em>{{ $ttdJabatan }}</em>
        </td>
    </tr>
</table>

<table class="surat" style="margin-top:18px;">
    <tr>
        <td class="lbl" style="width:200px;">Instansi yang dikunjungi</td>
        <td>a.&nbsp;&nbsp;Kantor .....<br><br>b.&nbsp;&nbsp;Kebun/PKS...<br><br>c.&nbsp;&nbsp;Lainnya....</td>
        <td style="width:70px;text-align:center;">Tiba</td>
        <td style="width:70px;text-align:center;">Pulang</td>
        <td style="width:90px;text-align:center;">Tanda<br>Tangan</td>
    </tr>
</table>

{{-- Lampiran: rincian biaya --}}
<div class="page-break"></div>

@include('partials.report-kop', [
    'kop' => $kop ?? null,
    'judul' => '',
    'filterTitle' => '',
    'pdf' => $isPdf,
])
<div class="lampiran-head">
    <strong>Lampiran</strong><br>
    Nomor&nbsp;&nbsp;&nbsp;: {{ $sppd->sppd_nomor }}@if($sppd->sppd_revisi_no > 0)/R{{ $sppd->sppd_revisi_no }}@endif<br>
    Tanggal&nbsp;&nbsp;: {{ $tglId($sppd->sppd_tanggal) }}
</div>

<h3 class="judul" style="margin-bottom:12px;">RINCIAN BIAYA PERJALANAN DINAS</h3>

<table class="surat">
    <thead>
        <tr style="font-weight:bold;text-align:center;">
            <td style="width:28px;">No</td><td>Nama</td>
            <td>Uang<br>Harian</td><td>Uang Makan</td><td>Uang Penginapan</td>
            <td>Lama Perjalanan<br>Dinas (Hari)</td><td>Total</td>
        </tr>
    </thead>
    <tbody>
        @php $grand = 0; @endphp
        @foreach($list as $i => $p)
        @php
            $hari = $p->hariEfektif();
            $total = $p->sppd_peserta_biaya ?? $p->hitungBiaya();
            $grand += $total;
        @endphp
        <tr>
            <td style="text-align:center;">{{ $i + 1 }}</td>
            <td>{{ $p->hasUser?->name }}</td>
            <td class="rp" style="text-align:right;">{{ $rp($p->sppd_peserta_uang_harian) }}</td>
            <td class="rp" style="text-align:right;">{{ $rp($p->sppd_peserta_uang_makan) }}</td>
            <td class="rp" style="text-align:right;">{{ $rp($p->sppd_peserta_uang_penginapan) }}</td>
            <td style="text-align:center;">{{ $hari }} hari</td>
            <td class="rp" style="text-align:right;">{{ $rp($total) }}</td>
        </tr>
        @endforeach
        <tr>
            <td colspan="6" style="text-align:center;font-weight:bold;">TOTAL</td>
            <td class="rp" style="text-align:right;font-weight:bold;">Rp. {{ number_format($grand, 0, ',', '.') }}</td>
        </tr>
    </tbody>
</table>

@include('partials.report-footer', ['footer' => $footer ?? null, 'pdf' => $isPdf])

{{-- Laporan hasil + action plan per peserta (bila sudah ada LPJ) --}}
@foreach($list->filter(fn ($p) => $p->sppd_peserta_hasil) as $p)
<div class="page-break"></div>

@include('partials.report-kop', [
    'kop' => $kop ?? null,
    'judul' => '',
    'filterTitle' => '',
    'pdf' => $isPdf,
])
<div class="lampiran-head">
    <strong>Lampiran</strong><br>
    Nomor&nbsp;&nbsp;&nbsp;: {{ $sppd->sppd_nomor }}-{{ $p->sppd_peserta_suffix }}@if($sppd->sppd_revisi_no > 0)/R{{ $sppd->sppd_revisi_no }}@endif<br>
    Tanggal&nbsp;&nbsp;: {{ $tglId($sppd->sppd_tanggal) }}
</div>

<h3 class="judul" style="margin-bottom:12px;">LAPORAN HASIL PERJALANAN DINAS</h3>

<table class="surat">
    <tr><td class="lbl" style="width:200px;">Nama</td><td>{{ $p->hasUser?->name }}</td></tr>
    <tr><td class="lbl">Tanggal Pelaksanaan</td><td>{{ $id($p->tanggalEfektif()[0]) }} s/d {{ $id($p->tanggalEfektif()[1]) }} ({{ $p->hariEfektif() }} hari)</td></tr>
    <tr><td class="lbl">Laporan Hasil</td><td>{!! $p->sppd_peserta_hasil !!}</td></tr>
    @if($p->sppd_peserta_action_plan)
    <tr><td class="lbl">Action Plan</td><td>{!! $p->sppd_peserta_action_plan !!}</td></tr>
    @endif
    @if(!empty($p->sppd_peserta_foto))
    <tr><td class="lbl">Foto Kondisi Lapangan</td><td>
        @foreach((array) $p->sppd_peserta_foto as $fp)
        @php $imgSrc = ($isPdf ? \App\Services\ReportKopService::imageDataUri('storage/'.$fp) : null) ?: fileUrl($fp); @endphp
        @if($imgSrc)<img src="{{ $imgSrc }}" style="width:220px;margin:0 8px 8px 0;border:1px solid #999;" alt="Foto kondisi">@endif
        @endforeach
    </td></tr>
    @endif
</table>

<p style="margin:14px 0 4px;text-align:justify;">
    Demikian laporan hasil perjalanan dinas ini saya buat dengan sebenarnya. Saya menyatakan bahwa
    kunjungan ke <strong>{{ $sppd->sppd_tempat_tujuan }}</strong> pada tanggal tersebut di atas
    <strong>benar telah dilaksanakan</strong> sesuai penugasan dalam SPPD
    Nomor {{ $sppd->sppd_nomor }}-{{ $p->sppd_peserta_suffix }}.
</p>

<table class="ttd">
    <tr>
        <td style="width:50%;text-align:center;vertical-align:middle;">
            Mengetahui,<br>Atasan / Pejabat Pemberi Perintah<br><br><br><br><br>
            (&#8212;&#8212;&#8212;&#8212;&#8212;&#8212;&#8212;&#8212;&#8212;&#8212;)
        </td>
        <td style="width:50%;text-align:center;vertical-align:middle;">
            {{ $tempatKeluar }}, {{ $tglId($p->tanggalEfektif()[1] ?? $sppd->sppd_tanggal) }}<br>
            Yang membuat pernyataan<br><br><br><br><br>
            <strong><u>{{ $p->hasUser?->name }}</u></strong><br>
            <em>{{ $p->hasUser?->jabatan ?: 'Pelaksana Perjalanan Dinas' }}</em>
        </td>
    </tr>
</table>
@endforeach

@if(!$isPdf)
<script>window.print();</script>
@endif
</body>
</html>
