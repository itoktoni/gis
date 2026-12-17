<x-layouts::app>
    <x-breadcrumb :items="[['url' => '/dashboard', 'label' => 'Home'], ['url' => '', 'label' => 'Report BBM']]" />

    <div class="content mt-4 lg:mt-0">
        <form method="GET" action="{{ moduleRoute('getPrint') }}" target="_blank">
            <x-card label="Filter Report BBM">
                <x-select col="3" name="bulan" label="Bulan" :options="$bulanOptions" :placeholder="false" :default="request('bulan', now()->format('Y-m'))" />
                <x-select col="3" name="bbm_kendaraan_user_id" label="User" :options="['' => 'Semua'] + $userOptions" :placeholder="false" :default="request('bbm_kendaraan_user_id')" />
                <x-select col="3" name="bbm_kendaraan_status" label="Sewa / COP" :options="['' => 'Semua'] + $statusOptions" :placeholder="false" :default="request('bbm_kendaraan_status')" />
                <x-input col="3" name="q" label="Cari Plat / User" :value="request('q')" placeholder="Mis. KH 1966 atau Darmansyah" />
            </x-card>

            <x-action :action="['print']">
                <button type="submit" class="inline-flex h-10 items-center justify-center gap-1 rounded-lg bg-primary px-4 text-sm font-semibold text-white transition-all hover:brightness-110">
                    <span class="material-symbols-outlined text-xl">visibility</span> Tampilkan
                </button>
                <button type="submit" formaction="{{ moduleRoute('getExportExcel') }}" formtarget="_self" class="inline-flex h-10 items-center justify-center gap-1 rounded-lg border border-outline-variant px-4 text-sm font-semibold text-on-surface-variant transition-all hover:bg-surface-container">
                    <span class="material-symbols-outlined text-xl">download</span> Export Excel
                </button>
            </x-action>
        </form>

        <div class="h-16"></div>
    </div>
</x-layouts::app>
