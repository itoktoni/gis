<?php /** @var App\Models\SuratTemplate $template */ ?>

<x-layouts::app>
    <x-breadcrumb :items="[['url' => moduleRoute('getTable'), 'label' => moduleLabel()], ['url' => '', 'label' => 'Buat SPPD']]" />

    <x-form :action="moduleRoute('postSppd')">
        <input type="hidden" name="surat_id_template" value="{{ $template->surat_template_id }}" />
        <x-card :label="'Buat SPPD — '.$template->surat_template_nama">
            @bind($model ?? null)

                <x-input col="4" name="surat_tanggal" label="Tanggal Surat" type="date" :value="date('Y-m-d')" />
                <x-select col="4" name="surat_id_divisi" label="Divisi (kode utk nomor)" :options="$divisiOptions" />
                <x-select col="4" name="kategori" label="Kategori" :options="$kategoriOptions" :default="'Mendesak'" />

                <x-input col="8" name="surat_nomor" label="Nomor Surat (otomatis, bisa diketik manual)" placeholder="Otomatis saat disimpan" />
                <div class="col-span-4 flex items-end pb-1">
                    <p id="nomorRef" class="text-xs text-on-surface-variant"></p>
                </div>

                <x-input col="6" name="tempat" label="Tempat Dikeluarkan" placeholder="Jakarta" />
                <x-input col="6" name="surat_lampiran" label="Lampiran" :value="'—'" />

                <x-select col="12" name="pegawai_ids[]" label="Pegawai Diperintah (bisa pilih banyak)" :options="$pegawaiOptions" :multiple="true" class="search" helper="Pilih pegawai, lalu isi jabatan masing-masing di bawah (otomatis terisi dari data user, bisa diubah)." />

                <div class="col-span-12">
                    <label class="font-body-sm text-body-sm font-bold text-on-surface-variant block mb-1">Jabatan Pegawai</label>
                    <div id="jabatanBox" class="space-y-2">
                        <p class="text-xs text-on-surface-variant" id="jabatanEmpty">Pilih pegawai dulu di atas.</p>
                    </div>
                </div>

                <x-select col="6" name="pejabat_id" label="Pejabat Yang Memerintahkan" :options="$pegawaiOptions" class="search" />
                <x-select col="6" name="penandatangan_id" label="Penandatangan" :options="$pegawaiOptions" class="search" helper="Jabatan penandatangan diambil dari data user (atau nama divisi bila kosong)." />

                <x-textarea col="12" name="maksud" label="Maksud & Tujuan" :rows="2" placeholder="Mis. survei lokasi kantor distrik" />
                <x-input col="12" name="tempat_tujuan" label="Tempat Tujuan" placeholder="Mis. Region 9 Kalimantan Tengah" />

                <x-input col="4" name="tgl_berangkat" label="Tanggal Berangkat" type="date" />
                <x-input col="4" name="tgl_kembali" label="Tanggal Kembali" type="date" />
                <x-input col="4" name="lama_tampil" label="Lama Perjalanan" :value="'-'" />

            @endbind
        </x-card>

        <x-action :model="$model" :action="['save']"/>
    </x-form>

    <script>
        (function () {
            var jabatanData = @json($pegawaiJabatan ?? []);
            var pegawaiSelect = document.querySelector('[name="pegawai_ids[]"]');
            var box = document.getElementById('jabatanBox');
            var emptyMsg = document.getElementById('jabatanEmpty');
            var tglInput = document.querySelector('[name="surat_tanggal"]');
            var divisiSelect = document.querySelector('[name="surat_id_divisi"]');
            var nomorInput = document.querySelector('[name="surat_nomor"]');
            var refInfo = document.getElementById('nomorRef');
            var berangkatInput = document.querySelector('[name="tgl_berangkat"]');
            var kembaliInput = document.querySelector('[name="tgl_kembali"]');
            var lamaInput = document.querySelector('[name="lama_tampil"]');
            var nomorManual = false;
            var lastSuggestion = '';
            if (nomorInput) nomorInput.addEventListener('input', function () {
                // Anggap manual hanya bila isinya beda dari saran terakhir
                // (ketikan yang sama persis / dikosongkan = tetap otomatis).
                nomorManual = this.value.trim() !== '' && this.value !== lastSuggestion;
            });

            function selectedIds() {
                if (!pegawaiSelect) return [];
                if (pegawaiSelect.tomselect) return pegawaiSelect.tomselect.getValue();
                return Array.prototype.slice.call(pegawaiSelect.selectedOptions || []).map(function (o) { return o.value; });
            }

            function selectedName(id) {
                if (pegawaiSelect && pegawaiSelect.tomselect) {
                    var opt = pegawaiSelect.tomselect.options[id];
                    if (opt) return (opt.text || '').split(' — ')[0];
                }
                if (pegawaiSelect) {
                    var el = pegawaiSelect.querySelector('option[value="' + id + '"]');
                    if (el) return (el.textContent || '').split(' — ')[0];
                }
                return '#' + id;
            }

            // Daftar jabatan per pegawai terpilih (bisa diubah, tersimpan per surat).
            function renderJabatan() {
                if (!box) return;
                var ids = selectedIds();
                box.innerHTML = '';
                if (!ids.length) {
                    if (emptyMsg) box.appendChild(emptyMsg);
                    return;
                }
                ids.forEach(function (id) {
                    var wrap = document.createElement('div');
                    wrap.className = 'grid grid-cols-12 gap-2 items-center';
                    var lab = document.createElement('label');
                    lab.className = 'col-span-12 md:col-span-4 text-sm font-semibold';
                    lab.textContent = selectedName(id);
                    var inp = document.createElement('input');
                    inp.type = 'text';
                    inp.name = 'jabatan[' + id + ']';
                    inp.value = jabatanData[id] || '';
                    inp.placeholder = 'Jabatan ' + selectedName(id);
                    inp.className = 'col-span-12 md:col-span-8 w-full rounded-lg border border-outline-variant bg-surface px-3 py-2 text-sm';
                    wrap.appendChild(lab);
                    wrap.appendChild(inp);
                    box.appendChild(wrap);
                });
            }

            // Nomor otomatis: base = surat terdekat sebelum tanggal (mendukung backdate).
            var previewTimer = null;
            function previewNomor() {
                if (!tglInput || !refInfo) return;
                var tgl = tglInput.value;
                var divId = divisiSelect ? divisiSelect.value : '';
                if (!tgl) { refInfo.textContent = ''; return; }
                clearTimeout(previewTimer);
                previewTimer = setTimeout(function () {
                    refInfo.textContent = 'Menghitung nomor...';
                    var url = "{{ route('surat.getNomorPreview') }}?tanggal=" + encodeURIComponent(tgl) + "&divisi_id=" + encodeURIComponent(divId || '');
                    fetch(url, { headers: { 'Accept': 'application/json' } })
                        .then(function (r) {
                            if (!r.ok) throw new Error('HTTP ' + r.status);
                            return r.json();
                        })
                        .then(function (j) {
                            if (j.nomor) lastSuggestion = j.nomor;
                            // Nomor otomatis terganti saat tanggal/divisi berubah,
                            // kecuali user sedang mengetik nomor sendiri.
                            if (!nomorManual && nomorInput && j.nomor) nomorInput.value = j.nomor;
                            refInfo.textContent = j.ref_nomor
                                ? 'Acuan: ' + j.ref_nomor + ' (' + (j.ref_tanggal || '-') + ') → base ' + j.base + ', urutan ke-' + j.n
                                : 'Belum ada surat acuan — nomor mulai dari base 0, silakan sesuaikan manual.';
                        })
                        .catch(function (e) { refInfo.textContent = 'Gagal menghitung nomor otomatis (' + (e && e.message ? e.message : 'cek koneksi') + ') — silakan ketik manual.'; });
                }, 300);
            }

            // Lama perjalanan inklusif: 3–7 Des = 5 hari.
            function calcLama() {
                if (!berangkatInput || !kembaliInput || !lamaInput) return;
                var a = berangkatInput.value, b = kembaliInput.value;
                if (!a || !b) { lamaInput.value = '-'; return; }
                var days = Math.round((new Date(b) - new Date(a)) / 86400000) + 1;
                lamaInput.value = days > 0 ? days + ' Hari' : '-';
            }

            if (pegawaiSelect) {
                pegawaiSelect.addEventListener('change', renderJabatan);
                (function hookTom(tries) {
                    if (!pegawaiSelect) return;
                    if (pegawaiSelect.tomselect) {
                        pegawaiSelect.tomselect.on('change', renderJabatan);
                    } else if (tries > 0) {
                        setTimeout(function () { hookTom(tries - 1); }, 300);
                    }
                })(20);
            }
            if (tglInput) tglInput.addEventListener('change', previewNomor);
            if (divisiSelect) {
                divisiSelect.addEventListener('change', previewNomor);
                // TomSelect mengganti select asli: dengarkan keduanya (native + instance).
                (function hookDivisiTom(tries) {
                    if (!divisiSelect) return;
                    if (divisiSelect.tomselect) {
                        divisiSelect.tomselect.on('change', previewNomor);
                    } else if (tries > 0) {
                        setTimeout(function () { hookDivisiTom(tries - 1); }, 300);
                    }
                })(20);
            }
            if (berangkatInput) berangkatInput.addEventListener('change', calcLama);
            if (kembaliInput) kembaliInput.addEventListener('change', calcLama);

            renderJabatan();
            previewNomor();
        })();
    </script>
</x-layouts::app>
