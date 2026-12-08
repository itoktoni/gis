<?php /** @var App\Models\Jabatan $model */ ?>

<x-layouts::app>
    <x-breadcrumb :items="[['url' => moduleRoute('getTable'), 'label' => moduleLabel()], ['url' => '', 'label' => isset($model) && $model->exists ? 'Update' : 'Create']]" />

    <x-form :model="$model">
        <x-card :label="moduleLabel()">
            @bind($model ?? null)

                <x-input col="4" name="jabatan_kode" label="Kode" placeholder="Mis. CRO" />
                <x-input col="8" name="jabatan_nama" label="Nama Jabatan" placeholder="Mis. Chief Region Officer" />
                <x-select col="6" name="jabatan_id_parent" label="Atasan Langsung" :options="$parentOptions" placeholder="-- Paling atas (tanpa atasan) --" helper="Posisi di atasnya pada bagan struktur." />
                <x-select col="6" name="jabatan_id_divisi" label="Divisi" :options="$divisiOptions" placeholder="-- Tanpa divisi --" />
                <x-input col="4" type="number" name="jabatan_urutan" label="Urutan" :value="$model->jabatan_urutan ?? 0" helper="Urutan tampil dalam satu level (kecil = kiri)." />
                <x-input col="8" name="jabatan_keterangan" label="Keterangan" />

            @endbind
        </x-card>

        <x-action :model="$model" :action="['save']"/>
    </x-form>
</x-layouts::app>
