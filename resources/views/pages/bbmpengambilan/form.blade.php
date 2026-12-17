<?php /** @var App\Models\BbmPengambilan $model */ ?>

<x-layouts::app>
    <x-breadcrumb :items="[['url' => moduleRoute('getTable'), 'label' => moduleLabel()], ['url' => '', 'label' => isset($model) && $model->exists ? 'Update' : 'Create']]" />

    <x-form :model="$model" enctype="multipart/form-data">
        <x-card :label="moduleLabel()">
            @bind($model ?? null)

                <x-select col="6" name="bbm_pengambilan_kendaraan_id" label="Kendaraan" :options="$kendaraanOptions" class="search" placeholder="-- Pilih kendaraan --" helper="Ketik nomor plat atau nama user untuk mencari." />
                <x-select col="6" name="bbm_pengambilan_user_id" label="User" :options="$userOptions" placeholder="-- Ikuti user kendaraan --" />
                <x-input col="6" type="date" name="bbm_pengambilan_tanggal" label="Tanggal" :value="$model?->bbm_pengambilan_tanggal?->format('Y-m-d') ?? now()->format('Y-m-d')" />
                <x-input col="6" name="bbm_pengambilan_liter" label="Jumlah (liter)" type="number" step="0.01" />
                <x-textarea col="12" name="bbm_pengambilan_keterangan" label="Keterangan" />

                <x-file
                    name="struk"
                    label="Struk BBM"
                    col="12"
                    accept="image/*,application/pdf"
                    capture="environment"
                    :preview="true"
                    :value="$model?->struk_url"
                    helper="Ambil foto struk via kamera / galeri, atau unggah PDF. Bisa diganti dan dihapus." />

                @if(isset($model) && $model->exists && $model->bbm_pengambilan_struk)
                <div class="col-span-12">
                    <x-checkbox name="remove_struk" label="Hapus struk yang tersimpan" :value="1" />
                </div>
                @endif

            @endbind
        </x-card>

        <x-action :model="$model" :action="['save']"/>
    </x-form>
</x-layouts::app>
