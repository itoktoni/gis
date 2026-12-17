<?php /** @var App\Models\Agenda $model */ ?>

<x-layouts::app>
    <x-breadcrumb :items="[['url' => moduleRoute('getTable'), 'label' => moduleLabel()], ['url' => '', 'label' => isset($model) && $model->exists ? 'Update' : 'Create']]" />

    <x-form :model="$model">
        <x-card :label="moduleLabel()">
            @bind($model ?? null)

                <x-input col="12" name="agenda_judul" label="Judul" />
                <x-textarea col="12" name="agenda_deskripsi" label="Deskripsi" />
                <x-input col="4" name="agenda_hari" label="Hari" placeholder="Mis. Senin" />
                <x-input col="4" type="date" name="agenda_tanggal" label="Tanggal" />
                <x-input col="4" name="agenda_jam" label="Jam" placeholder="Mis. 08.00 - selesai" />
                <x-input col="6" name="agenda_tempat" label="Tempat" />
                <x-input col="6" name="agenda_tag" label="Tag" />
                <x-input col="6" name="agenda_icon" label="Icon (material symbol)" placeholder="Mis. event" />
                <x-input col="6" name="agenda_urutan" label="Urutan" type="number" />
                <x-checkbox col="12" name="agenda_aktif" label="Aktif ditampilkan di Beranda HP" :checked="$model?->agenda_aktif ?? true" />

            @endbind
        </x-card>

        <x-action :model="$model" :action="['save']"/>
    </x-form>
</x-layouts::app>
