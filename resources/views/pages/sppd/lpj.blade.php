<?php /** @var App\Models\SppdPeserta $peserta */ ?>

<x-layouts::app>
    <x-breadcrumb :items="[['url' => moduleRoute('getTable'), 'label' => moduleLabel()], ['url' => moduleRoute('getShow', ['id' => $peserta->sppd_peserta_id_sppd]), 'label' => $peserta->hasSppd?->sppd_nomor], ['url' => '', 'label' => 'LPJ — ' . ($peserta->hasUser?->name ?? '')]]" />

    <x-form :action="moduleRoute('postLpj', ['id' => $peserta->sppd_peserta_id])" :model="$peserta" enctype="multipart/form-data">
        <x-card :label="'Pertanggungjawaban — ' . ($peserta->hasUser?->name ?? '') . ' (' . $peserta->nomor_individual . ')'">
            @bind($peserta ?? null)
                <x-input col="6" name="aktual_berangkat" label="Tanggal Aktual Berangkat" type="date" :value="$peserta->sppd_peserta_aktual_berangkat?->toDateString() ?? $peserta->sppd_peserta_tgl_berangkat->toDateString()" helper="Beda dari rencana = tercatat sebagai revisi." />
                <x-input col="6" name="aktual_kembali" label="Tanggal Aktual Kembali" type="date" :value="$peserta->sppd_peserta_aktual_kembali?->toDateString() ?? $peserta->sppd_peserta_tgl_kembali->toDateString()" />
                <x-wysiwyg col="12" name="hasil" label="Laporan Hasil Perjalanan Dinas" :model="['hasil' => $peserta->sppd_peserta_hasil]" helper="Tuliskan hasil / capaian dari perjalanan dinas ini." />
                <x-wysiwyg col="12" name="action_plan" label="Action Plan (Rencana Tindak Lanjut)" :model="['action_plan' => $peserta->sppd_peserta_action_plan]" helper="Langkah lanjutan setelah perjalanan dinas (opsional)." />
            @endbind

            @if(!empty($peserta->foto_urls))
            <div class="col-span-12 grid grid-cols-2 md:grid-cols-5 gap-3 mt-1">
                @foreach($peserta->foto_urls as $fu)
                <div class="relative rounded-xl overflow-hidden border border-outline-variant">
                    <img src="{{ $fu }}" alt="Foto kondisi" class="w-full h-28 object-cover">
                    <label class="absolute bottom-1 left-1 inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-black/60 text-white text-[11px] cursor-pointer">
                        <input type="checkbox" name="remove_foto[]" value="{{ ($peserta->sppd_peserta_foto ?? [])[$loop->index] ?? '' }}" class="rounded"> Hapus
                    </label>
                </div>
                @endforeach
            </div>
            @endif

            <x-file name="foto[]" label="Foto Kondisi Lapangan" col="12" :multiple="true" accept="image/*" capture="environment" helper="Ambil foto via kamera HP atau pilih dari galeri. Maks 5 foto, masing-masing 5MB. Terlampir di PDF." />
            {{-- Pratinjau instan: thumbnail langsung tampil begitu file dipilih --}}
            <div id="foto-preview" class="col-span-12 grid grid-cols-2 md:grid-cols-5 gap-3 mt-2"></div>
            <script>
            (function () {
                var input = document.querySelector('input[name="foto[]"]');
                var box = document.getElementById('foto-preview');
                if (!input || !box) return;
                input.addEventListener('change', function () {
                    box.innerHTML = '';
                    Array.from(input.files || []).forEach(function (f) {
                        if (!f.type.startsWith('image/')) return;
                        var url = URL.createObjectURL(f);
                        var wrap = document.createElement('div');
                        wrap.className = 'relative rounded-xl overflow-hidden border border-primary';
                        wrap.innerHTML = '<img src="' + url + '" alt="Pratinjau" class="w-full h-28 object-cover">'
                            + '<span class="absolute bottom-1 left-1 px-2 py-0.5 rounded-lg bg-primary text-white text-[11px]">Baru — klik Save untuk menyimpan</span>';
                        box.appendChild(wrap);
                    });
                });
            })();
            </script>
            @if($errors->has('foto') || $errors->has('foto.0') || $errors->has('foto.*'))
            <span class="col-span-12 font-label-caps text-label-caps text-error mt-1 block">{{ $errors->first('foto') ?: $errors->first('foto.0') }}</span>
            @endif
        </x-card>

        <x-action :model="$model" :action="['save']" :cancel="moduleRoute('getShow', ['id' => $peserta->sppd_peserta_id_sppd])">
            @can('print', $model)
            <a href="{{ moduleRoute('getPrint', ['id' => $peserta->sppd_peserta_id_sppd]) }}?peserta={{ $peserta->sppd_peserta_id }}" target="_blank" class="inline-flex items-center justify-center gap-1 h-8 md:h-10 px-2.5 md:px-4 text-xs md:text-sm font-semibold rounded-lg border border-outline-variant text-on-surface-variant bg-surface-container hover:bg-surface-container-high transition-all active:scale-95 shrink-0">
                <span class="material-symbols-outlined text-base md:text-xl">print</span>
                <span class="hidden sm:inline">Cetak LPJ</span>
            </a>
            @endcan
            @can('exportpdf', $model)
            <a href="{{ moduleRoute('getExportPdf', ['id' => $peserta->sppd_peserta_id_sppd]) }}?peserta={{ $peserta->sppd_peserta_id }}" target="_blank" class="inline-flex items-center justify-center gap-1 h-8 md:h-10 px-2.5 md:px-4 text-xs md:text-sm font-semibold rounded-lg border border-outline-variant text-on-surface-variant bg-surface-container hover:bg-surface-container-high transition-all active:scale-95 shrink-0">
                <span class="material-symbols-outlined text-base md:text-xl">picture_as_pdf</span>
                <span class="hidden sm:inline">Export PDF</span>
            </a>
            @endcan
            @can('exportdocx', $model)
            <a href="{{ moduleRoute('getExportDocx', ['id' => $peserta->sppd_peserta_id]) }}" target="_blank" class="inline-flex items-center justify-center gap-1 h-8 md:h-10 px-2.5 md:px-4 text-xs md:text-sm font-semibold rounded-lg border border-outline-variant text-on-surface-variant bg-surface-container hover:bg-surface-container-high transition-all active:scale-95 shrink-0">
                <span class="material-symbols-outlined text-base md:text-xl">description</span>
                <span class="hidden sm:inline">Export DOCX</span>
            </a>
            @endcan
        </x-action>
    </x-form>

    <x-wysiwyg-script />
</x-layouts::app>
