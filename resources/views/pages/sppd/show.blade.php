<?php /** @var App\Models\Sppd $sppd */ ?>

<x-layouts::app>
    <x-breadcrumb :items="[['url' => moduleRoute('getTable'), 'label' => moduleLabel()], ['url' => '', 'label' => $sppd->sppd_nomor]]" />

    <x-card :label="'SPPD ' . $sppd->nomor_revisi">
        <div class="col-span-12 grid grid-cols-12 gap-3 text-sm">
            <div class="col-span-6"><span class="font-bold">Nomor:</span> {{ $sppd->nomor_revisi }}</div>
            <div class="col-span-6"><span class="font-bold">Tanggal:</span> {{ $sppd->sppd_tanggal?->format('d/m/Y') }}</div>
            <div class="col-span-6"><span class="font-bold">Rencana:</span> {{ $sppd->sppd_tgl_berangkat?->format('d/m/Y') }} s/d {{ $sppd->sppd_tgl_kembali?->format('d/m/Y') }} ({{ $sppd->sppd_lama_hari }} hari)</div>
            <div class="col-span-6"><span class="font-bold">Tujuan:</span> {{ $sppd->sppd_tempat_tujuan }}</div>
            <div class="col-span-12"><span class="font-bold">Maksud:</span><div class="prose max-w-none">{!! $sppd->sppd_maksud !!}</div></div>
            <div class="col-span-6"><span class="font-bold">Pejabat Pemberi Perintah:</span> {{ \App\Models\User::find($sppd->sppd_pejabat)?->name ?? $sppd->sppd_pejabat ?? '-' }}</div>
            <div class="col-span-6"><span class="font-bold">Penandatangan:</span> {{ \App\Models\User::find($sppd->sppd_penandatangan)?->name ?? $sppd->sppd_penandatangan ?? '-' }}@if($sppd->sppd_jabatan_ttd) ({{ $sppd->sppd_jabatan_ttd }})@endif</div>
            <div class="col-span-6"><span class="font-bold">Status:</span> {{ $sppd->sppd_status }}@if($sppd->sppd_revisi_no > 0) (revisi ke-{{ $sppd->sppd_revisi_no }})@endif</div>
        </div>
    </x-card>

    <x-card :label="'Peserta (' . $sppd->hasPeserta->count() . ' orang)'">
        <div class="col-span-12 overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left border-b">
                    <th class="p-2">Sfx</th><th class="p-2">Nama</th><th class="p-2">Rencana</th><th class="p-2">Aktual</th>
                    <th class="p-2">Hari</th><th class="p-2">Biaya</th><th class="p-2">Status</th><th class="p-2">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sppd->hasPeserta as $p)
                <tr class="border-b">
                    <td class="p-2 font-mono">{{ $p->sppd_peserta_suffix }}</td>
                    <td class="p-2">{{ $p->hasUser?->name }}</td>
                    <td class="p-2">{{ $p->sppd_peserta_tgl_berangkat?->format('d/m') }}–{{ $p->sppd_peserta_tgl_kembali?->format('d/m/Y') }}</td>
                    <td class="p-2">
                        @if($p->sppd_peserta_aktual_berangkat)
                            {{ $p->sppd_peserta_aktual_berangkat?->format('d/m') }}–{{ $p->sppd_peserta_aktual_kembali?->format('d/m/Y') }}
                            @if($p->isRevisi()) <span class="text-xs font-bold">(revisi)</span>@endif
                        @else - @endif
                    </td>
                    <td class="p-2">{{ $p->hariEfektif() }} hr</td>
                    <td class="p-2">Rp {{ number_format($p->sppd_peserta_biaya ?? $p->hitungBiaya(), 0, ',', '.') }}</td>
                    <td class="p-2">{{ \App\Enums\SppdStatusEnum::getDescription($p->sppd_peserta_status) }}</td>
                    <td class="p-2 whitespace-nowrap">
                        @can('lpj', $model)
                            @if(in_array($p->sppd_peserta_status, ['dinas', 'lpj']))
                            <a href="{{ moduleRoute('getLpj', ['id' => $p->sppd_peserta_id]) }}" class="btn btn-sm">LPJ</a>
                            @endif
                        @endcan
                        @can('verify', $model)
                            @if($p->sppd_peserta_status !== 'paid')
                            <a href="{{ moduleRoute('getVerify', ['id' => $p->sppd_peserta_id]) }}" class="btn btn-sm">Verifikasi</a>
                            @endif
                            @if($p->sppd_peserta_status === 'verified')
                            <a href="{{ moduleRoute('getPay', ['id' => $p->sppd_peserta_id]) }}" class="btn btn-sm">Bayar</a>
                            @endif
                        @endcan
                        <a href="{{ moduleRoute('getPrint', ['id' => $sppd->sppd_id]) }}?peserta={{ $p->sppd_peserta_id }}" class="btn btn-sm">Laporan</a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        </div>
    </x-card>

    <div class="flex gap-2 mt-3">
        <a href="{{ moduleRoute('getPrint', ['id' => $sppd->sppd_id]) }}" class="btn">Cetak Semua</a>
        <a href="{{ moduleRoute('getExportPdf', ['id' => $sppd->sppd_id]) }}" class="btn">Export PDF</a>
        <a href="{{ moduleRoute('getTable') }}" class="btn">Kembali</a>
    </div>
</x-layouts::app>
