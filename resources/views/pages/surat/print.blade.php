<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 110px 25px 75px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 12pt; line-height: 1.6; color: #111; margin: 0; }
        .meta { margin-bottom: 16px; }
        .meta td { vertical-align: top; padding: 1px 6px 1px 0; }
        .isi { text-align: justify; }
        .isi table { width: 100%; border-collapse: collapse; margin: 8px 0; }
        .ttd { margin-top: 40px; width: 100%; }
        .ttd td { text-align: center; vertical-align: top; }
    </style>
</head>
<body>
    {{-- Logo header (berulang tiap halaman). Diatur di Settings → Website. --}}
    @include('partials.report-kop', ['kop' => $kop ?? null, 'pdf' => true])

    <table class="meta">
        <tr><td>Nomor</td><td>:</td><td>{{ $surat->surat_nomor ?? '-' }}</td></tr>
        <tr><td>Lampiran</td><td>:</td><td>{{ $surat->surat_lampiran ?? '-' }}</td></tr>
        @if($surat->surat_perihal)<tr><td>Perihal</td><td>:</td><td>{{ $surat->surat_perihal }}</td></tr>@endif
        @if($surat->surat_kepada)<tr><td>Kepada</td><td>:</td><td>{{ $surat->surat_kepada }}</td></tr>@endif
        @if($surat->surat_dari)<tr><td>Dari</td><td>:</td><td>{{ $surat->surat_dari }}</td></tr>@endif
    </table>

    <div class="isi">{!! $surat->surat_isi !!}</div>

    <table class="ttd">
        <tr>
            <td></td>
            <td>
                {{ formatDate($surat->surat_tanggal) }}<br><br><br><br>
                ( ........................................ )
            </td>
        </tr>
    </table>

    {{-- Logo footer (berulang tiap halaman). Blok TTD tidak dipakai di sini
        karena surat sudah membawa tanda tangannya sendiri di isi. --}}
    @if(! empty($kopImgFooter))
    <div style="position:fixed;bottom:-60px;left:0;right:0;text-align:center;">
        <img src="{{ $kopImgFooter }}" alt="Footer" style="width:100%;max-height:50px;">
    </div>
    @endif
</body>
</html>
