<?php /** @var App\Models\Sppd $model */ ?>

<x-layouts::app>
    <x-breadcrumb :items="[['url' => moduleRoute('getTable'), 'label' => moduleLabel()], ['url' => '', 'label' => isset($model) && $model->exists ? 'Update' : 'Create']]" />

    <x-form :model="$model">
        <x-card :label="moduleLabel()">
            @bind($model ?? null)

                <x-input col="6" name="sppd_tanggal" label="Tanggal Surat" type="date" :value="$model->sppd_tanggal?->format('Y-m-d') ?? date('Y-m-d')" />
                <x-input col="6" name="sppd_tempat_keluar" label="Tempat Dikeluarkan" :value="$model->sppd_tempat_keluar ?? 'Pangkalan Bun'" />

                @if(!($model->exists ?? false))
                <x-select col="12" name="peserta_ids[]" label="Peserta (bisa pilih banyak)" :options="$userOptions" :multiple="true" class="search" helper="Satu SPPD satu nomor — harga otomatis dari data user, bisa diubah per peserta di bawah." />

                <div class="col-span-12">
                    <label class="font-body-sm text-body-sm font-bold text-on-surface-variant block mb-1">Biaya per Peserta (Rp/hari, otomatis dari data user)</label>
                    <div id="biayaBox" class="space-y-2">
                        <p class="text-xs text-on-surface-variant" id="biayaEmpty">Pilih peserta dulu di atas.</p>
                    </div>
                </div>
                @endif

                <x-select col="6" name="sppd_pejabat" label="Pejabat yang Memberi Perintah" :options="$userOptions" class="search" />
                <x-select col="6" name="sppd_penandatangan" label="Penandatangan" :options="$userOptions" class="search" />
                <x-input col="12" name="sppd_jabatan_ttd" label="Jabatan Penandatangan" :value="$model->sppd_jabatan_ttd ?? config('sppd.penandatangan_jabatan')" />

                <x-input col="12" name="sppd_tempat_tujuan" label="Tempat Tujuan" placeholder="Mis. Region 9 Kalimantan Tengah" />
                <x-wysiwyg col="12" name="sppd_maksud" label="Maksud / Keterangan" helper="Deskripsi tujuan dan keperluan perjalanan dinas." />

                <x-input col="4" name="sppd_tgl_berangkat" label="Tanggal Berangkat (rencana)" type="date" />
                <x-input col="4" name="sppd_tgl_kembali" label="Tanggal Kembali (rencana)" type="date" />
                <div class="col-span-12 md:col-span-4 flex items-end pb-1">
                    <p class="text-xs text-on-surface-variant">Nomor surat otomatis saat disimpan.</p>
                </div>

                @if(isset($model) && $model->exists && $model->hasPeserta->isNotEmpty())
                <div class="col-span-12 mt-2">
                    <label class="font-body-sm text-body-sm font-bold text-on-surface-variant block mb-1">Biaya per Peserta (Rp/hari)</label>
                    <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left border-b">
                                <th class="p-2">Peserta</th><th class="p-2">Status</th>
                                <th class="p-2">Uang Harian</th><th class="p-2">Uang Makan</th><th class="p-2">Uang Penginapan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($model->hasPeserta as $p)
                            <tr class="border-b">
                                <td class="p-2">{{ $p->hasUser?->name }}</td>
                                <td class="p-2">{{ \App\Enums\SppdStatusEnum::getDescription($p->sppd_peserta_status) }}</td>
                                @if($p->sppd_peserta_status === 'paid')
                                <td class="p-2" colspan="3"><span class="text-xs">Terkunci — sudah dibayar ({{ $p->hariEfektif() }} hari x Rp {{ number_format($p->sppd_peserta_uang_harian + $p->sppd_peserta_uang_makan + $p->sppd_peserta_uang_penginapan, 0, ',', '.') }} = Rp {{ number_format($p->sppd_peserta_biaya, 0, ',', '.') }})</span></td>
                                @else
                                <td class="p-2"><input type="number" min="0" step="1000" name="biaya[{{ $p->sppd_peserta_id }}][harian]" value="{{ $p->sppd_peserta_uang_harian }}" class="w-full rounded-lg border border-outline-variant px-2 py-1" /></td>
                                <td class="p-2"><input type="number" min="0" step="1000" name="biaya[{{ $p->sppd_peserta_id }}][makan]" value="{{ $p->sppd_peserta_uang_makan }}" class="w-full rounded-lg border border-outline-variant px-2 py-1" /></td>
                                <td class="p-2"><input type="number" min="0" step="1000" name="biaya[{{ $p->sppd_peserta_id }}][penginapan]" value="{{ $p->sppd_peserta_uang_penginapan }}" class="w-full rounded-lg border border-outline-variant px-2 py-1" /></td>
                                @endif
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                    </div>
                </div>
                @endif

            @endbind
        </x-card>

        <x-action :model="$model" :action="['save']"/>
    </x-form>

    <x-wysiwyg-script />

    @if(!($model->exists ?? false))
    <script>
        (function () {
            var prices = @json($userPrices ?? []);
            var sel = document.querySelector('[name="peserta_ids[]"]');
            var box = document.getElementById('biayaBox');
            var emptyMsg = document.getElementById('biayaEmpty');

            function selectedIds() {
                if (!sel) return [];
                if (sel.tomselect) return sel.tomselect.getValue();
                return Array.prototype.slice.call(sel.selectedOptions || []).map(function (o) { return o.value; });
            }

            function selectedName(id) {
                if (sel && sel.tomselect) {
                    var opt = sel.tomselect.options[id];
                    if (opt) return (opt.text || '').split(' — ')[0];
                }
                if (sel) {
                    var el = sel.querySelector('option[value="' + id + '"]');
                    if (el) return (el.textContent || '').split(' — ')[0];
                }
                return '#' + id;
            }

            function renderBiaya() {
                if (!box) return;
                var ids = selectedIds();
                box.innerHTML = '';
                if (!ids.length) {
                    if (emptyMsg) box.appendChild(emptyMsg);
                    return;
                }
                ids.forEach(function (id) {
                    var p = prices[id] || { harian: 0, makan: 0, penginapan: 0 };
                    var wrap = document.createElement('div');
                    wrap.className = 'grid grid-cols-12 gap-2 items-center border border-outline-variant rounded-lg p-2';
                    var lab = document.createElement('div');
                    lab.className = 'col-span-12 md:col-span-3 text-sm font-semibold';
                    lab.textContent = selectedName(id);
                    wrap.appendChild(lab);
                    [['harian', 'U. Harian', p.harian], ['makan', 'U. Makan', p.makan], ['penginapan', 'U. Inap', p.penginapan]].forEach(function (f) {
                        var cell = document.createElement('div');
                        cell.className = 'col-span-4 md:col-span-3';
                        var l = document.createElement('label');
                        l.className = 'block text-[10px] text-on-surface-variant mb-0.5';
                        l.textContent = f[1];
                        var inp = document.createElement('input');
                        inp.type = 'number';
                        inp.min = '0';
                        inp.step = '1000';
                        inp.name = 'biaya[' + id + '][' + f[0] + ']';
                        inp.value = f[2];
                        inp.className = 'w-full rounded-lg border border-outline-variant px-2 py-1 text-sm';
                        cell.appendChild(l);
                        cell.appendChild(inp);
                        wrap.appendChild(cell);
                    });
                    box.appendChild(wrap);
                });
            }

            if (sel) {
                sel.addEventListener('change', renderBiaya);
                (function hookTom(tries) {
                    if (!sel) return;
                    if (sel.tomselect) {
                        sel.tomselect.on('change', renderBiaya);
                    } else if (tries > 0) {
                        setTimeout(function () { hookTom(tries - 1); }, 300);
                    }
                })(20);
            }
            renderBiaya();
        })();
    </script>
    @endif
</x-layouts::app>
