<?php /** @var App\Models\SppdPeserta $peserta */ ?>

<x-layouts::app>
    <x-breadcrumb :items="[['url' => moduleRoute('getTable'), 'label' => moduleLabel()], ['url' => moduleRoute('getShow', ['id' => $peserta->sppd_peserta_id_sppd]), 'label' => $peserta->hasSppd?->sppd_nomor], ['url' => '', 'label' => 'Bayar — ' . ($peserta->hasUser?->name ?? '')]]" />

    <x-card :label="'Pembayaran (' . $peserta->nomor_individual . ')'">
        <div class="col-span-12 grid grid-cols-12 gap-3 text-sm">
            <div class="col-span-4"><span class="font-bold">Hari:</span> {{ $peserta->hariEfektif() }} hari</div>
            <div class="col-span-4"><span class="font-bold">Tarif:</span> Rp {{ number_format($peserta->sppd_peserta_tarif_harian, 0, ',', '.') }}</div>
            <div class="col-span-4"><span class="font-bold">Total:</span> Rp {{ number_format($peserta->sppd_peserta_biaya ?? $peserta->hitungBiaya(), 0, ',', '.') }}</div>
        </div>
    </x-card>

    <x-form :action="moduleRoute('postPay', ['id' => $peserta->sppd_peserta_id])" :model="$peserta" enctype="multipart/form-data">
        <x-card :label="'Bukti Pembayaran'">
            @bind($peserta ?? null)
                <x-file name="bukti" label="Bukti Transfer" col="12" accept="image/*,.pdf" :value="$peserta->bukti_url" helper="Opsional — bukti transfer / kuitansi." />
            @endbind
        </x-card>

        <x-action :model="$model" :action="['save']" :cancel="moduleRoute('getShow', ['id' => $peserta->sppd_peserta_id_sppd])" />
    </x-form>
</x-layouts::app>
