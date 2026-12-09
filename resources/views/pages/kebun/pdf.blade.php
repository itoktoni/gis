<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Infografis {{ $model->kebun_nama }}</title>
<style>
  * { font-family: DejaVu Sans, sans-serif; }
  body { color: #1a1a1a; font-size: 11px; margin: 0; padding: 24px; }
  .kop { text-align: center; border-bottom: 3px double #21452b; padding-bottom: 10px; margin-bottom: 14px; }
  .kop h1 { font-size: 16px; margin: 0; color: #21452b; }
  .kop p { margin: 2px 0 0; font-size: 10px; color: #555; }
  .hero { background: #21452b; color: #fff; border-radius: 8px; padding: 12px 14px; margin-bottom: 12px; }
  .hero h2 { margin: 0; font-size: 18px; }
  .hero p { margin: 3px 0 0; font-size: 10px; }
  .cards { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
  .cards td { width: 25%; text-align: center; border: 1px solid #ddd; padding: 8px 4px; }
  .cards .n { font-size: 20px; font-weight: bold; }
  .sec { border: 1px solid #ddd; border-radius: 6px; padding: 10px 12px; margin-bottom: 10px; }
  .sec h3 { margin: 0 0 2px; font-size: 12px; color: #21452b; text-transform: uppercase; }
  .sec .sub { margin: 0 0 8px; font-size: 9px; color: #888; }
  table.list { width: 100%; border-collapse: collapse; font-size: 10px; }
  table.list th, table.list td { border: 1px solid #ccc; padding: 4px 6px; text-align: left; }
  table.list th { background: #f0f4ef; }
  .foot { margin-top: 14px; font-size: 9px; color: #777; text-align: right; }
  .pagebreak { page-break-before: always; }
  .ai { background: #f6faf6; border-left: 4px solid #428a55; padding: 8px 10px; white-space: pre-line; }

  /* --- Profil Lahan infografis --- */
  .kpi { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 0 -6px 8px; }
  .kpi td { width: 33.3%; border-radius: 6px; padding: 8px 10px; color: #fff; }
  .kpi .lbl { font-size: 8px; text-transform: uppercase; letter-spacing: .5px; opacity: .85; }
  .kpi .val { font-size: 17px; font-weight: bold; margin: 1px 0; }
  .kpi .pct { font-size: 9px; opacity: .9; }
  .stack { width: 100%; border-collapse: collapse; margin: 2px 0 4px; }
  .stack td { height: 14px; padding: 0; }
  .legend { width: 100%; border-collapse: collapse; font-size: 10px; margin-bottom: 8px; }
  .legend td { padding: 3px 4px; border-bottom: 1px solid #eee; vertical-align: middle; }
  .legend .dot { width: 10px; height: 10px; border-radius: 5px; display: inline-block; }
  .legend .r { text-align: right; white-space: nowrap; }
  .mini { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 0 -6px 4px; }
  .mini td { width: 25%; background: #f4f6f4; border: 1px solid #e2e8e2; border-radius: 6px; padding: 6px 8px; text-align: center; }
  .mini .v { font-size: 12px; font-weight: bold; color: #21452b; }
  .mini .l { font-size: 8px; color: #666; text-transform: uppercase; }
  .prod { width: 100%; border-collapse: collapse; background: #fafcf9; border: 1px solid #e2e8e2; border-radius: 6px; font-size: 10px; }
  .prod td { padding: 5px 8px; }
</style>
</head>
<body>
  <div class="kop">
    <h1>LAPORAN INFOGRAFIS &amp; SUMMARY KEBUN</h1>
    <p>{{ $model->hasPt ? $model->hasPt->pt_kode.' - '.$model->hasPt->pt_nama : '-' }} • Distrik: {{ $model->hasDistrik ? $model->hasDistrik->distrik_kode.' - '.$model->hasDistrik->distrik_nama : '-' }}</p>
  </div>

  <div class="hero">
    <h2>{{ $model->kebun_nama }} (#{{ $model->field_primary }})</h2>
    <p>Status: {{ $model->kebun_status ?? '-' }} • Kabupaten: {{ $model->kebun_kabupaten ?? '-' }} • Koordinat: {{ $model->kebun_lat ?? '-' }}, {{ $model->kebun_lng ?? '-' }}</p>
  </div>

  <table class="cards">
    <tr>
      <td><div class="n">{{ $summary['total'] }}</div>Total Kejadian</td>
      <td><div class="n" style="color:#c00">{{ $summary['open'] }}</div>Terbuka</td>
      <td><div class="n" style="color:#1a56db">{{ $summary['proses'] }}</div>Diproses</td>
      <td><div class="n" style="color:#1a7f37">{{ $summary['selesai'] }}</div>Selesai</td>
    </tr>
  </table>

  @php
    $fmtHa = fn($v) => $v === null ? '—' : number_format((float) $v, 2, ',', '.').' ha';
    $totalAreal = (float) ($model->kebun_total_areal ?? 0);
    $dikelola = (float) ($model->kebun_luas_dikelola ?? 0);
    $luasTM = (float) ($model->kebun_luas_ha ?? 0);
    $base = $totalAreal > 0 ? $totalAreal : max(1, $dikelola);
    $arealSegs = [
      ['Areal Tanam', (float) ($model->kebun_areal_tanam ?? 0), '#21452b'],
      ['Hutan', (float) ($model->kebun_area_hutan ?? 0), '#428a55'],
      ['Terbuka & Belukar', (float) ($model->kebun_lahan_terbuka_belukar ?? 0), '#e0a100'],
      ['Emplasemen', (float) ($model->kebun_emplasemen ?? 0), '#74586a'],
    ];
    $tanamSegs = [
      ['Inti', (float) ($model->kebun_inti ?? 0), '#21452b'],
      ['Plasma', (float) ($model->kebun_plasma ?? 0), '#428a55'],
      ['Masyarakat', (float) ($model->kebun_masyarakat ?? 0), '#e0a100'],
    ];
    $tanamTot = max(1, array_sum(array_column($tanamSegs, 1)));
    $pctDikelola = $totalAreal > 0 ? round($dikelola / $totalAreal * 100) : 0;
    $pctTM = $base > 0 ? round($luasTM / $base * 100) : 0;
  @endphp

  <div class="sec">
    <h3>Profil Lahan</h3>
    <p class="sub">Gambaran penguasaan &amp; penggunaan areal kebun (hektar)</p>

    {{-- KPI utama --}}
    <table class="kpi">
      <tr>
        <td style="background:#21452b">
          <div class="lbl">Total Areal</div>
          <div class="val">{{ $model->kebun_total_areal !== null ? number_format((float) $model->kebun_total_areal, 2, ',', '.') : '—' }} ha</div>
          <div class="pct">100% basis areal</div>
        </td>
        <td style="background:#2f6b3f">
          <div class="lbl">Luas Dikelola</div>
          <div class="val">{{ $model->kebun_luas_dikelola !== null ? number_format((float) $model->kebun_luas_dikelola, 2, ',', '.') : '—' }} ha</div>
          <div class="pct">{{ $pctDikelola }}% dari total areal</div>
        </td>
        <td style="background:#4a4a4a">
          <div class="lbl">Luas TM (Planted)</div>
          <div class="val">{{ $model->kebun_luas_ha !== null ? number_format((float) $model->kebun_luas_ha, 2, ',', '.') : '—' }} ha</div>
          <div class="pct">{{ $pctTM }}% dari basis</div>
        </td>
      </tr>
    </table>

    {{-- Stacked bar komposisi areal --}}
    <table class="stack"><tr>
      @foreach($arealSegs as $s)
        @if($s[1] > 0)
        <td style="width:{{ round($s[1] / max(1, array_sum(array_column($arealSegs, 1))) * 100) }}%;background:{{ $s[2] }}"></td>
        @endif
      @endforeach
    </tr></table>

    {{-- Legenda komposisi areal --}}
    <table class="legend">
      @foreach($arealSegs as $s)
      <tr>
        <td style="width:14px"><span class="dot" style="background:{{ $s[2] }}"></span></td>
        <td>{{ $s[0] }}</td>
        <td class="r"><strong>{{ number_format($s[1], 2, ',', '.') }} ha</strong> • {{ $base > 0 ? round($s[1] / $base * 100) : 0 }}%</td>
      </tr>
      @endforeach
      <tr>
        <td style="width:14px"><span class="dot" style="background:#9aa5b1"></span></td>
        <td>Areal Non-Tanam</td>
        <td class="r"><strong>{{ $fmtHa($model->kebun_areal_non_tanam) }}</strong></td>
      </tr>
    </table>

    {{-- Komposisi areal tanam --}}
    <p class="sub" style="margin-top:4px">Komposisi areal tanam</p>
    <table class="stack"><tr>
      @foreach($tanamSegs as $s)
        @if($s[1] > 0)
        <td style="width:{{ round($s[1] / $tanamTot * 100) }}%;background:{{ $s[2] }}"></td>
        @endif
      @endforeach
    </tr></table>
    <table class="legend">
      @foreach($tanamSegs as $s)
      <tr>
        <td style="width:14px"><span class="dot" style="background:{{ $s[2] }}"></span></td>
        <td>{{ $s[0] }}</td>
        <td class="r"><strong>{{ number_format($s[1], 2, ',', '.') }} ha</strong> • {{ round($s[1] / $tanamTot * 100) }}%</td>
      </tr>
      @endforeach
    </table>

    {{-- Status penguasaan --}}
    <table class="mini">
      <tr>
        <td><div class="v">{{ $fmtHa($model->kebun_sukarela) }}</div><div class="l">Sukarela</div></td>
        <td><div class="v">{{ $fmtHa($model->kebun_sepihak) }}</div><div class="l">Sepihak</div></td>
        <td><div class="v">{{ $fmtHa($model->kebun_luas_sitaan_satgas_pkh) }}</div><div class="l">Sitaan Satgas PKH</div></td>
        <td><div class="v">{{ $model->kebun_jumlah_pohon !== null ? number_format($model->kebun_jumlah_pohon, 0, ',', '.') : '—' }}</div><div class="l">Pohon</div></td>
      </tr>
    </table>

    {{-- Produksi --}}
    <table class="prod">
      <tr>
        <td>Target Produksi: <strong>{{ $model->kebun_target_produksi_kg !== null ? number_format($model->kebun_target_produksi_kg, 0, ',', '.').' kg' : '—' }}</strong></td>
        <td>RKAP: <strong>{{ $model->kebun_rkap_kg !== null ? number_format($model->kebun_rkap_kg, 0, ',', '.').' kg' : '—' }}</strong></td>
        <td>{{ $blokCount }} blok • {{ $lhpCount }} LHP</td>
      </tr>
    </table>
  </div>

  <div class="sec">
    <h3>Summary / Ringkasan AI</h3>
    <p class="sub">Rentang kejadian {{ $summary['terlama']?->format('d M Y') ?? '-' }} s/d {{ $summary['terakhir']?->format('d M Y') ?? '-' }}</p>
    <div class="ai">{{ $aiSummary ?: 'Belum ada ringkasan AI. Buka halaman detail kebun lalu klik "Ringkas dengan AI".' }}</div>
  </div>

  <div class="sec pagebreak">
    <h3>Riwayat Kejadian ({{ $masalah->count() }})</h3>
    @if($masalah->isEmpty())
      <p>Belum ada kejadian tercatat.</p>
    @else
    <table class="list">
      <tr><th style="width:70px">Tanggal</th><th>Permasalahan</th><th style="width:70px">Status</th><th>Action Plan</th></tr>
      @foreach($masalah->take(50) as $m)
      <tr>
        <td>{{ $m->masalah_tanggal?->format('d/m/Y') ?? '-' }}</td>
        <td>{{ $m->masalah_permasalahan }}</td>
        <td>{{ $m->status_label }}</td>
        <td>{{ $m->masalah_rtl ?? '-' }}</td>
      </tr>
      @endforeach
    </table>
    @if($masalah->count() > 50)<p>... dan {{ $masalah->count() - 50 }} kejadian lainnya.</p>@endif
    @endif
  </div>

  @if($model->kebun_keterangan)<div class="sec"><h3>Keterangan</h3><p>{{ $model->kebun_keterangan }}</p></div>@endif

  <div class="foot">Dicetak {{ $generatedAt->format('d M Y H:i') }} oleh {{ $generatedBy ?? 'sistem' }} • APNKALTENG2</div>
</body>
</html>
