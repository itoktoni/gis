<?php /** @var App\Models\BbmPengambilan $record */ ?>

<x-layouts::app>
    <x-breadcrumb :items="[
        ['url' => moduleRoute('getTable'), 'label' => moduleLabel()],
        ['url' => '', 'label' => 'Verifikasi Struk #'.$record->field_primary],
    ]" />

    <x-form :model="$record" :action="moduleRoute('postVerify', ['id' => $record->field_primary])" enctype="multipart/form-data">
        <x-card :label="'Verifikasi Struk #'.$record->field_primary">
            @bind($record)

                <div class="col-span-12 grid grid-cols-2 md:grid-cols-4 gap-3 text-sm mb-2">
                    <div class="rounded-lg bg-surface-container px-3 py-2"><span class="block text-[11px] text-on-surface-variant">Kendaraan</span><strong>{{ $record->hasKendaraan?->bbm_kendaraan_plat ?? '-' }}</strong></div>
                    <div class="rounded-lg bg-surface-container px-3 py-2"><span class="block text-[11px] text-on-surface-variant">User</span><strong>{{ $record->hasUser?->name ?? $record->hasKendaraan?->nama_tampil ?? '-' }}</strong></div>
                    <div class="rounded-lg px-3 py-2 {{ $record->bbm_pengambilan_status === 'diverifikasi' ? 'bg-green-100' : ($record->bbm_pengambilan_status === 'ditolak' ? 'bg-red-100' : 'bg-amber-100') }}"><span class="block text-[11px] text-on-surface-variant">Status</span><strong>{{ $record->status_label }}</strong></div>
                </div>

                @if($record->bbm_pengambilan_bukti_pdf)
                <div class="col-span-12">
                    <a href="{{ route('bbm-verifikasi.getExportPdf', ['id' => $record->field_primary]) }}" class="text-primary underline">Unduh Bukti PDF bertanda tangan</a>
                </div>
                @endif

                <x-input col="6" type="date" name="bbm_pengambilan_tanggal" label="Tanggal" />
                <x-input col="6" name="bbm_pengambilan_liter" label="Jumlah (liter)" type="number" step="0.01" />

                <x-file
                    name="struk"
                    label="Struk BBM (bisa diubah / di-capture)"
                    col="12"
                    accept="image/*,application/pdf"
                    capture="environment"
                    :preview="true"
                    :value="$record->struk_url"
                    helper="Ambil foto struk asli via kamera atau pilih dari galeri. File lama akan diganti." />

                @if($record->bbm_pengambilan_struk)
                <div class="col-span-12">
                    @if(str_contains(strtolower($record->bbm_pengambilan_struk), '.pdf'))
                    <a href="{{ $record->struk_url }}" target="_blank" class="text-primary underline">Lihat struk terunggah (PDF)</a>
                    @else
                    <img src="{{ $record->struk_url }}" alt="Struk BBM" class="h-40 rounded-lg border border-outline-variant">
                    @endif
                    <div class="mt-2"><x-checkbox name="remove_struk" label="Hapus struk terunggah" :value="1" /></div>
                </div>
                @endif

                <x-select col="6" name="bbm_pengambilan_status" label="Hasil Verifikasi" :options="$statusOptions" :default="$record->bbm_pengambilan_status" />
                <x-checkbox col="6" name="bbm_pengambilan_struk_diterima" label="Struk asli BBM diterima" :checked="$record->bbm_pengambilan_struk_diterima" />

                <x-textarea col="12" name="bbm_pengambilan_catatan" label="Catatan SDM" :value="$record->bbm_pengambilan_catatan" />

                @if($record->hasVerifier)
                <div class="col-span-12 text-xs text-on-surface-variant">
                    Diverifikasi oleh <strong>{{ $record->hasVerifier->name }}</strong>
                    pada {{ $record->bbm_pengambilan_verified_at?->format('d/m/Y H:i') }}
                </div>
                @endif

            @endbind
        </x-card>

        <x-action :model="$record" :action="['save']"/>
    </x-form>
</x-layouts::app>
