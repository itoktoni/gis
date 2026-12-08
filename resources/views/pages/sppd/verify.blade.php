<?php /** @var App\Models\SppdPeserta $peserta */ ?>

<x-layouts::app>
    <x-breadcrumb :items="[['url' => moduleRoute('getTable'), 'label' => moduleLabel()], ['url' => moduleRoute('getShow', ['id' => $peserta->sppd_peserta_id_sppd]), 'label' => $peserta->hasSppd?->sppd_nomor], ['url' => '', 'label' => 'Verifikasi — ' . ($peserta->hasUser?->name ?? '')]]" />

    <x-card :label="'LPJ Peserta (' . $peserta->nomor_individual . ')'">
        <div class="col-span-12 grid grid-cols-12 gap-3 text-sm">
            <div class="col-span-6"><span class="font-bold">Rencana:</span> {{ $peserta->sppd_peserta_tgl_berangkat?->format('d/m/Y') }} s/d {{ $peserta->sppd_peserta_tgl_kembali?->format('d/m/Y') }}</div>
            <div class="col-span-6"><span class="font-bold">Aktual:</span> {{ $peserta->sppd_peserta_aktual_berangkat?->format('d/m/Y') ?? '-' }} s/d {{ $peserta->sppd_peserta_aktual_kembali?->format('d/m/Y') ?? '-' }} ({{ $peserta->hariEfektif() }} hari)</div>
            <div class="col-span-12"><span class="font-bold">Hasil:</span><br>{!! $peserta->sppd_peserta_hasil ?? '-' !!}</div>
            @if($peserta->sppd_peserta_action_plan)
            <div class="col-span-12"><span class="font-bold">Action Plan:</span><br>{!! $peserta->sppd_peserta_action_plan !!}</div>
            @endif
        </div>
    </x-card>

    <x-form :action="moduleRoute('postVerify', ['id' => $peserta->sppd_peserta_id])" :model="$peserta" enctype="multipart/form-data">
        <x-card :label="'Verifikasi Finance'">
            @bind($peserta ?? null)
                <x-input col="4" name="aktual_berangkat" label="Aktual Berangkat (final)" type="date" :value="$peserta->sppd_peserta_aktual_berangkat?->toDateString() ?? $peserta->sppd_peserta_tgl_berangkat->toDateString()" />
                <x-input col="4" name="aktual_kembali" label="Aktual Kembali (final)" type="date" :value="$peserta->sppd_peserta_aktual_kembali?->toDateString() ?? $peserta->sppd_peserta_tgl_kembali->toDateString()" />
                <div class="col-span-12 md:col-span-4 flex items-end pb-1">
                    <p class="text-sm">Estimasi: <strong>{{ $peserta->hariEfektif() }} hari</strong> (otomatis dari tanggal aktual)</p>
                </div>
                <x-input col="4" name="uang_harian" label="Uang Harian (Rp/hari)" type="number" :value="$peserta->sppd_peserta_uang_harian" />
                <x-input col="4" name="uang_makan" label="Uang Makan (Rp/hari)" type="number" :value="$peserta->sppd_peserta_uang_makan" />
                <x-input col="4" name="uang_penginapan" label="Uang Penginapan (Rp/hari)" type="number" :value="$peserta->sppd_peserta_uang_penginapan" />
                <x-textarea col="12" name="catatan" label="Catatan Finance" :rows="2" :value="$peserta->sppd_peserta_catatan" />
            @endbind

            <x-file name="bukti" label="Bukti Pembayaran" col="12" accept="image/*,.pdf" :value="$peserta->bukti_url" helper="Opsional — bukti transfer / kuitansi. Terlampir di arsip." />

            <div class="col-span-12">
                <label class="inline-flex items-center gap-2 text-sm font-semibold cursor-pointer">
                    <input type="checkbox" name="sudah_dibayar" value="1" class="rounded border-outline-variant text-green-600 focus:ring-green-500 w-5 h-5">
                    Sudah dibayar (langsung tandai PAID saat verifikasi ini disimpan)
                </label>
            </div>
        </x-card>

        <x-action :model="$model" :action="['save']" :cancel="moduleRoute('getShow', ['id' => $peserta->sppd_peserta_id_sppd])" />
    </x-form>
</x-layouts::app>
