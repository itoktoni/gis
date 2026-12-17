<?php /** @var App\Models\Users $model */ ?>

<x-layouts::app>
    <x-breadcrumb :items="[['url' => moduleRoute('getTable'), 'label' => moduleLabel()], ['url' => '', 'label' => isset($model) && $model->exists ? 'Update' : 'Create']]" />

    <x-form :model="$model" enctype="multipart/form-data">
        <x-card :label="moduleLabel()">
            @bind($model ?? null)

                <x-input col="6" name="name" />
                <x-input col="6" name="email" />
                <x-input col="6" name="nik" label="NIK" placeholder="Nomor induk karyawan" />
                <x-input col="6" name="phone" label="No. HP" />
                <x-input col="6" type="password" name="password" />
                <x-select col="6" name="role" :options="$role"/>
                <x-input col="6" name="jabatan" label="Jabatan" placeholder="Mis. Staf Pengadaan" />
                <x-select col="6" name="user_id_jabatan" label="Posisi Struktural" :options="$jabatanOptions" placeholder="-- Tanpa posisi --" helper="Untuk bagan struktur organisasi." />
                <x-select col="6" name="user_id_distrik" label="Distrik" :options="$distrikOptions" class="search" placeholder="-- Tanpa distrik --" helper="Fallback HP saat dropdown check-in kosong." />
                <x-select col="6" name="user_id_kebun" label="Kebun" :options="$kebunOptions" class="search" placeholder="-- Tanpa kebun --" helper="Fallback HP saat dropdown kebun kosong." />
                <x-input col="4" type="date" name="tanggal_lahir" label="Tanggal Lahir" />
                <x-input col="4" type="date" name="tanggal_masuk" label="Tanggal Masuk" />
                <x-select col="4" name="status_karyawan" label="Status Karyawan" :options="$statusKaryawan" />
                <x-input col="6" type="date" name="kontrak_mulai" label="Kontrak Mulai" helper="Wajib bila status Kontrak." />
                <x-input col="6" type="date" name="kontrak_selesai" label="Kontrak Selesai" helper="Wajib bila status Kontrak." />

                @if(isset($model) && $model->exists)
                <div class="col-span-12 grid grid-cols-3 gap-3 text-sm">
                    <div class="rounded-lg bg-surface-container px-3 py-2"><span class="block text-[11px] text-on-surface-variant">Usia</span><strong>{{ $model->usia !== null ? $model->usia.' tahun' : '-' }}</strong></div>
                    <div class="rounded-lg bg-surface-container px-3 py-2"><span class="block text-[11px] text-on-surface-variant">Masa kerja</span><strong>{{ $model->masa_kerja ?? '-' }}</strong></div>
                    <div class="rounded-lg px-3 py-2 {{ $model->kontrak_sisa_hari !== null && $model->kontrak_sisa_hari <= 30 ? 'bg-amber-100' : 'bg-surface-container' }}"><span class="block text-[11px] text-on-surface-variant">Sisa kontrak</span><strong>{{ $model->kontrak_sisa_hari !== null ? $model->kontrak_sisa_hari.' hari' : '-' }}</strong></div>
                </div>
                @endif

                <x-input col="4" name="user_uang_harian" label="Uang Harian SPPD (Rp/hari)" type="number" helper="Tarif per orang, otomatis terisi saat jadi peserta SPPD." />
                <x-input col="4" name="user_uang_makan" label="Uang Makan SPPD (Rp/hari)" type="number" />
                <x-input col="4" name="user_uang_penginapan" label="Uang Penginapan SPPD (Rp/hari)" type="number" />

                <x-select col="12" name="kebun_ids[]" label="Batasi Akses Kebun" :multiple="true" size="6" :options="$kebunOptions" :default="$model?->hasKebunList->pluck('kebun_id')->all() ?? []" helper="Kosongkan = akses semua kebun. Tahan Ctrl/Shift + klik untuk memilih beberapa (mis. hanya 2 kebun)." />

                <x-file
                    name="avatar"
                    label="Foto Profil"
                    col="12"
                    accept="image/*"
                    capture="environment"
                    :preview="true"
                    :value="$model?->avatar_url"
                    helper="Ambil foto via kamera di HP atau pilih dari galeri" />

            @endbind
        </x-card>

        <x-action :model="$model" :action="['save']"/>
    </x-form>
</x-layouts::app>
