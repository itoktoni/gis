<?php /** @var App\Models\BbmKendaraan $model */ ?>

<x-layouts::app>
    <x-breadcrumb :items="[['url' => moduleRoute('getTable'), 'label' => moduleLabel()], ['url' => '', 'label' => isset($model) && $model->exists ? 'Update' : 'Create']]" />

    <x-form :model="$model">
        <x-card :label="moduleLabel()">
            @bind($model ?? null)

                <x-input col="6" name="bbm_kendaraan_plat" label="No Plat Kendaraan" placeholder="Mis. KH 1966 YC" />
                <x-select col="6" name="bbm_kendaraan_user_id" label="User" :options="$userOptions" placeholder="-- Tanpa user --" helper="Kendaraan melekat 1:1 ke user. Kosongkan untuk kendaraan pool." />
                <x-input col="6" name="bbm_kendaraan_nama" label="Nama Pemakai (sumber)" placeholder="Nama sesuai daftar BBM" />
                <x-select col="6" name="bbm_kendaraan_status" label="Sewa / COP" :options="$statusOptions" placeholder="-- Pilih --" />
                <x-select col="6" name="bbm_kendaraan_jenis" label="Jenis Kendaraan" :options="$jenisOptions" helper="Mobil = 100 liter/bulan, Motor = 60 liter/bulan." />
                <x-input col="6" name="bbm_kendaraan_type" label="Type Kendaraan" placeholder="Mis. Hilux, Pajero, Innova" />
                <x-input col="6" name="bbm_kendaraan_jatah" label="Jatah per Bulan (liter)" type="number" :value="$model?->bbm_kendaraan_jatah ?? 100" helper="Mobil 100 liter, motor 60 liter per bulan. Bisa disesuaikan." />
                <x-checkbox col="6" name="bbm_kendaraan_unlimited" label="Unlimited (tanpa batas jatah)" :checked="$model?->bbm_kendaraan_unlimited ?? false" helper="Pemakaian tetap dicatat dan muncul di Jatah Bulanan serta Report BBM." />
                <x-textarea col="12" name="bbm_kendaraan_keterangan" label="Keterangan" />

            @endbind
        </x-card>

        <x-action :model="$model" :action="['save']"/>
    </x-form>
</x-layouts::app>
