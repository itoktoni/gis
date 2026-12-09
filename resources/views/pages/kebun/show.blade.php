<?php /** @var App\Models\Kebun $model */ ?>

<x-layouts::app>
    <x-breadcrumb :items="[['url' => moduleRoute('getTable'), 'label' => moduleLabel()], ['url' => '', 'label' => $model->kebun_nama]]" />

    <div class="flex w-full flex-col gap-4 pb-24">
        {{-- Header hero --}}
        <div class="flex flex-col gap-4 rounded-xl bg-surface-container-lowest p-4 shadow-sm sm:p-5">
            <div class="flex flex-wrap items-center justify-end gap-2">
                <div class="inline-flex items-center gap-1.5 rounded-full bg-tertiary-fixed px-3 py-1 text-on-tertiary-fixed shadow-sm">
                    <span class="relative flex h-2 w-2"><span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-tertiary-container opacity-75"></span><span class="relative inline-flex h-2 w-2 rounded-full bg-tertiary-container"></span></span>
                    <span class="text-[10px] font-bold uppercase tracking-wider">{{ $model->kebun_status ?? 'Tanpa status' }}</span>
                </div>
            </div>
            <div class="flex flex-col justify-between gap-3 xl:flex-row xl:items-center">
                <div class="flex min-w-0 flex-col gap-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="tracking-tight text-primary text-[22px] font-semibold leading-7">{{ $model->kebun_nama }}</h1>
                        <span class="rounded bg-surface-container-high px-2 py-0.5 text-[12px] font-semibold text-on-surface-variant">#{{ $model->field_primary }}</span>
                    </div>
                    <p class="flex flex-wrap items-center gap-1 text-[14px] text-on-surface-variant">
                        <span class="material-symbols-outlined text-[18px] text-primary">domain</span>
                        PT: <span class="font-semibold text-on-surface">{{ $model->hasPt ? $model->hasPt->pt_kode.' - '.$model->hasPt->pt_nama : '-' }}</span>
                        <span>• Distrik: {{ $model->hasDistrik ? $model->hasDistrik->distrik_kode.' - '.$model->hasDistrik->distrik_nama : '-' }}</span>
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ moduleRoute('getTable') }}" wire:navigate class="inline-flex items-center gap-1.5 rounded-lg bg-surface-container-high px-3 py-2.5 text-[12px] font-semibold shadow-sm transition-all hover:bg-surface-container-highest"><span class="material-symbols-outlined text-[18px]">arrow_back</span><span>Kembali</span></a>
                    <a href="{{ moduleRoute('getExportPdf', ['id' => $model->field_primary]) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-lg bg-error px-3 py-2.5 text-[12px] font-semibold text-white shadow-sm transition-all hover:brightness-110"><span class="material-symbols-outlined text-[18px]">picture_as_pdf</span><span>PDF Infografis</span></a>
                    <a href="/masalah/table?filters[masalah_id_kebun][$eq]={{ $model->field_primary }}" class="inline-flex items-center gap-1.5 rounded-lg bg-surface-container-high px-3 py-2.5 text-[12px] font-semibold shadow-sm transition-all hover:bg-surface-container-highest"><span class="material-symbols-outlined text-[18px]">report_problem</span><span>Modul Masalah</span></a>
                </div>
            </div>
        </div>

        {{-- Summary + profil 60/40 --}}
        <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-12">
            <div class="flex flex-col gap-4 lg:col-span-7">
                <div class="flex flex-col gap-3 rounded-xl bg-surface-container-lowest p-4 shadow-sm sm:p-5">
                    <div class="flex items-center justify-between pb-1">
                        <div class="flex flex-col">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-secondary">Ringkasan Kejadian</span>
                            <h2 class="text-[18px] font-semibold leading-6">Summary</h2>
                        </div>
                        <x-button id="aiBtn" variant="primary" onclick="aiSummary()">✦ Ringkas dengan AI</x-button>
                    </div>
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        <div class="flex flex-col gap-1 rounded-xl bg-surface-container-low p-3 text-center"><span class="text-[26px] font-bold leading-8">{{ $summary['total'] }}</span><span class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant">Total</span></div>
                        <div class="flex flex-col gap-1 rounded-xl bg-surface-container-low p-3 text-center"><span class="text-[26px] font-bold leading-8 text-error">{{ $summary['open'] }}</span><span class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant">Terbuka</span></div>
                        <div class="flex flex-col gap-1 rounded-xl bg-surface-container-low p-3 text-center"><span class="text-[26px] font-bold leading-8 text-primary">{{ $summary['proses'] }}</span><span class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant">Diproses</span></div>
                        <div class="flex flex-col gap-1 rounded-xl bg-surface-container-low p-3 text-center"><span class="text-[26px] font-bold leading-8 text-success">{{ $summary['selesai'] }}</span><span class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant">Selesai</span></div>
                    </div>
                    <p class="text-[12px] text-on-surface-variant">Rentang: <strong>{{ $summary['terlama']?->format('d M Y') ?? '-' }}</strong> → <strong>{{ $summary['terakhir']?->format('d M Y') ?? '-' }}</strong> • Berdiri: {{ $model->created_at?->format('d M Y') ?? '-' }}</p>
                    <div id="aiBox" class="hidden rounded-xl border border-primary/30 bg-primary/10 p-3"></div>
                </div>

                {{-- Timeline history --}}
                <div class="flex flex-col gap-4 rounded-xl bg-surface-container-lowest p-4 shadow-sm sm:p-5">
                    <div class="flex items-center justify-between pb-1">
                        <div class="flex flex-col">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-secondary">Log History</span>
                            <h2 class="text-[18px] font-semibold leading-6">Kejadian (terbaru dulu)</h2>
                        </div>
                        <span class="flex items-center gap-1 rounded-lg bg-surface-container px-2 py-1 text-[12px] font-semibold text-primary"><span class="material-symbols-outlined text-[18px]">history</span><span>{{ $masalah->count() }} kejadian</span></span>
                    </div>
                    <div class="relative flex flex-col">
                        @forelse($masalah as $m)
                        @php $done = $m->masalah_status === 'selesai'; $active = in_array($m->masalah_status, ['open', 'proses']); @endphp
                        <div class="relative flex gap-3 @if(!$loop->last) pb-4 @endif">
                            <div class="flex flex-col items-center">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full shadow-sm @if($done) bg-success text-white @else bg-error text-white ring-4 ring-error/20 @endif">
                                    <span class="material-symbols-outlined text-[20px]">@if($done) check @else warning @endif</span>
                                </div>
                                @if(!$loop->last)<div class="w-0.5 flex-1 rounded-full @if($done) bg-success/60 @else bg-outline-variant @endif" style="min-height:24px"></div>@endif
                            </div>
                            <div class="grow rounded-xl border p-3 shadow-sm flex flex-col gap-1 @if($done) border-success/30 bg-success/10 @else border-error/30 bg-error/10 @endif">
                                <div class="flex flex-wrap items-center justify-between gap-1">
                                    <span class="text-[14px] font-semibold">{{ $m->masalah_permasalahan }}
                                        <span class="ml-1 rounded-full px-2 py-0.5 text-[10px] font-bold uppercase text-white @if($done) bg-success @else bg-error @endif">{{ $m->status_label }}</span>
                                    </span>
                                    <span class="flex items-center gap-1 text-[12px] text-on-surface-variant"><span class="material-symbols-outlined text-[14px]">schedule</span>{{ $m->masalah_tanggal?->format('d M Y') ?? '-' }}</span>
                                </div>
                                @if($m->masalah_rtl)<div class="mt-1 flex items-center gap-1.5 rounded-lg bg-surface-container-lowest border border-outline-variant/50 px-2 py-1 text-[12px]"><span class="material-symbols-outlined text-[16px] text-primary">task_alt</span><span><strong>Action Plan:</strong> {{ $m->masalah_rtl }}</span></div>@endif
                                @if($m->masalah_kondisi || $m->masalah_dampak || $m->masalah_penyebab)<details class="mt-1 rounded-lg bg-surface-container-lowest/60 px-2 py-1 text-[12px]"><summary class="cursor-pointer font-semibold text-on-surface-variant">Detail</summary><div class="flex flex-col gap-0.5 pt-1">@if($m->masalah_kondisi)<p><strong>Kondisi:</strong> {{ $m->masalah_kondisi }}</p>@endif@if($m->masalah_dampak)<p><strong>Dampak:</strong> {{ $m->masalah_dampak }}</p>@endif@if($m->masalah_penyebab)<p><strong>Penyebab:</strong> {{ $m->masalah_penyebab }}</p>@endif</div></details>@endif
                                @if($m->masalah_file)<a href="{{ $m->file_url }}" target="_blank" class="mt-1 inline-flex w-fit items-center gap-1 text-[12px] font-semibold text-primary hover:underline"><span class="material-symbols-outlined text-[15px]">attach_file</span> Lampiran</a>@endif
                            </div>
                        </div>
                        @empty
                        <div class="rounded-lg border border-dashed border-outline-variant p-3 text-center text-[12px] text-outline">Belum ada kejadian tercatat.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- RIGHT: profil + form --}}
            <div class="flex flex-col gap-4 lg:col-span-5">
                <div class="flex flex-col gap-3 rounded-xl bg-surface-container-lowest p-4 shadow-sm sm:p-5">
                    <div class="flex items-center justify-between"><span class="text-[10px] font-bold uppercase tracking-wider text-on-surface-variant">Profil Kebun</span><span class="material-symbols-outlined text-[20px] text-primary">map</span></div>
                    <dl class="grid grid-cols-3 gap-y-2 text-[14px]">
                        <dt class="text-on-surface-variant">Luas TM</dt><dd class="col-span-2 font-semibold">{{ $model->kebun_luas_ha ?? '-' }} ha</dd>
                        <dt class="text-on-surface-variant">Pohon</dt><dd class="col-span-2 font-semibold">{{ $model->kebun_jumlah_pohon !== null ? number_format($model->kebun_jumlah_pohon, 0, ',', '.') : '-' }}</dd>
                        <dt class="text-on-surface-variant">Target</dt><dd class="col-span-2 font-semibold">{{ $model->kebun_target_produksi_kg !== null ? number_format($model->kebun_target_produksi_kg, 0, ',', '.').' kg' : '-' }}</dd>
                        <dt class="text-on-surface-variant">RKAP</dt><dd class="col-span-2 font-semibold">{{ $model->kebun_rkap_kg !== null ? number_format($model->kebun_rkap_kg, 0, ',', '.').' kg' : '-' }}</dd>
                        <dt class="text-on-surface-variant">Koordinat</dt><dd class="col-span-2 font-mono text-[13px]">{{ $model->kebun_lat ?? '-' }}, {{ $model->kebun_lng ?? '-' }}</dd>
                    </dl>
                </div>

                @php
                    $tanamSegs = array_values(array_filter([
                        ['label' => 'Inti', 'v' => (float) ($model->kebun_inti ?? 0), 'c' => '#21452b'],
                        ['label' => 'Plasma', 'v' => (float) ($model->kebun_plasma ?? 0), 'c' => '#428a55'],
                        ['label' => 'Masyarakat', 'v' => (float) ($model->kebun_masyarakat ?? 0), 'c' => '#e0a100'],
                    ], fn($s) => $s['v'] > 0));
                    $tanamTot = array_sum(array_column($tanamSegs, 'v'));
                    $arealSegs = array_values(array_filter([
                        ['label' => 'Areal Tanam', 'v' => (float) ($model->kebun_areal_tanam ?? 0), 'c' => '#21452b'],
                        ['label' => 'Hutan', 'v' => (float) ($model->kebun_area_hutan ?? 0), 'c' => '#428a55'],
                        ['label' => 'Terbuka & Belukar', 'v' => (float) ($model->kebun_lahan_terbuka_belukar ?? 0), 'c' => '#e0a100'],
                        ['label' => 'Emplasemen', 'v' => (float) ($model->kebun_emplasemen ?? 0), 'c' => '#74586a'],
                    ], fn($s) => $s['v'] > 0));
                    $arealTot = (float) ($model->kebun_total_areal ?? 0) ?: array_sum(array_column($arealSegs, 'v'));
                    $fmtHa = fn($v) => $v === null || $v === '' ? '—' : number_format((float) $v, 2, ',', '.').' ha';
                @endphp
                <div class="flex flex-col gap-3 rounded-xl bg-surface-container-lowest p-4 shadow-sm sm:p-5">
                    <div class="flex items-center justify-between"><span class="text-[10px] font-bold uppercase tracking-wider text-on-surface-variant">Luasan Kebun</span><span class="material-symbols-outlined text-[20px] text-primary">landscape</span></div>
                    <div class="grid grid-cols-2 gap-2">
                        <div class="rounded-xl bg-surface-container-low p-3 text-center"><p class="text-[20px] font-bold leading-7">{{ $model->kebun_total_areal !== null ? number_format((float) $model->kebun_total_areal, 1, ',', '.') : '—' }}</p><p class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant">Total Areal (ha)</p></div>
                        <div class="rounded-xl bg-surface-container-low p-3 text-center"><p class="text-[20px] font-bold leading-7 text-primary">{{ $model->kebun_luas_dikelola !== null ? number_format((float) $model->kebun_luas_dikelola, 1, ',', '.') : '—' }}</p><p class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant">Luas Dikelola (ha)</p></div>
                    </div>
                    @if(count($arealSegs))
                    <div>
                        <p class="mb-1 text-[11px] font-bold uppercase tracking-wider text-on-surface-variant">Komposisi Areal</p>
                        <div class="flex h-4 gap-0.5 overflow-hidden rounded-full bg-surface-container-low">
                            @foreach($arealSegs as $s)<div style="flex:{{ $s['v'] }};background:{{ $s['c'] }}" title="{{ $s['label'] }}: {{ $fmtHa($s['v']) }}"></div>@endforeach
                        </div>
                        <div class="mt-1.5 flex flex-wrap gap-x-3 gap-y-1 text-[12px] text-on-surface-variant">
                            @foreach($arealSegs as $s)<span class="inline-flex items-center gap-1"><i class="inline-block h-2.5 w-2.5 rounded" style="background:{{ $s['c'] }}"></i>{{ $s['label'] }} <b class="text-on-surface">{{ $arealTot ? round($s['v'] / $arealTot * 100) : 0 }}%</b></span>@endforeach
                        </div>
                    </div>
                    @endif
                    @if(count($tanamSegs))
                    <div>
                        <p class="mb-1 text-[11px] font-bold uppercase tracking-wider text-on-surface-variant">Komposisi Areal Tanam</p>
                        <div class="flex h-2.5 gap-0.5 overflow-hidden rounded-full bg-surface-container-low">
                            @foreach($tanamSegs as $s)<div style="flex:{{ $s['v'] }};background:{{ $s['c'] }}" title="{{ $s['label'] }}: {{ $fmtHa($s['v']) }}"></div>@endforeach
                        </div>
                        <div class="mt-1.5 flex flex-wrap gap-x-3 gap-y-1 text-[12px] text-on-surface-variant">
                            @foreach($tanamSegs as $s)<span class="inline-flex items-center gap-1"><i class="inline-block h-2.5 w-2.5 rounded" style="background:{{ $s['c'] }}"></i>{{ $s['label'] }} <b class="text-on-surface">{{ $tanamTot ? round($s['v'] / $tanamTot * 100) : 0 }}%</b></span>@endforeach
                        </div>
                    </div>
                    @endif
                    <dl class="grid grid-cols-3 gap-y-1.5 border-t border-outline-variant/50 pt-2 text-[13px]">
                        <dt class="text-on-surface-variant">Sukarela</dt><dd class="col-span-2 text-right font-semibold">{{ $fmtHa($model->kebun_sukarela) }}</dd>
                        <dt class="text-on-surface-variant">Sepihak</dt><dd class="col-span-2 text-right font-semibold">{{ $fmtHa($model->kebun_sepihak) }}</dd>
                        <dt class="text-on-surface-variant">Sitaan Satgas PKH</dt><dd class="col-span-2 text-right font-semibold">{{ $fmtHa($model->kebun_luas_sitaan_satgas_pkh) }}</dd>
                        <dt class="text-on-surface-variant">Areal Non Tanam</dt><dd class="col-span-2 text-right font-semibold">{{ $fmtHa($model->kebun_areal_non_tanam) }}</dd>
                    </dl>
                </div>

                <div class="rounded-xl bg-surface-container-lowest p-4 shadow-sm sm:p-5">
                    <h3 class="mb-2 flex items-center gap-1.5 text-[14px] font-semibold text-primary"><span class="material-symbols-outlined text-[18px]">add_circle</span> Input Permasalahan</h3>
                    <x-form :model="new \App\Models\Masalah" action="/masalah/create" enctype="multipart/form-data">
                        <input type="hidden" name="masalah_id_kebun" value="{{ $model->field_primary }}" />
                        <input type="hidden" name="redirect" value="{{ request()->url() }}" />
                        @bind(null)
                        <div class="grid grid-cols-12 gap-5">
                            <x-input col="6" type="date" name="masalah_tanggal" label="Tanggal" :value="old('masalah_tanggal', date('Y-m-d'))" />
                            <x-select col="6" name="masalah_status" label="Status" :options="\App\Models\Masalah::statusOptions()" />
                            <x-textarea col="12" name="masalah_permasalahan" label="Permasalahan" />
                            <x-textarea col="12" name="masalah_rtl" label="Action Plan" />
                            <x-file name="masalah_file" label="Foto / Dokumentasi" col="12" accept="image/*" capture="environment"
                                :preview="true"
                                helper="Ambil foto via kamera di HP atau pilih dari galeri (maks 5MB)" />
                            <details class="col-span-12 rounded-lg border border-outline-variant/50 px-3 py-2">
                                <summary class="cursor-pointer text-[12px] font-semibold text-on-surface-variant">Detail opsional (kondisi / dampak / penyebab)</summary>
                                <div class="grid grid-cols-12 gap-5 pt-3">
                                    <x-textarea col="12" name="masalah_kondisi" label="Kondisi" />
                                    <x-textarea col="12" name="masalah_dampak" label="Dampak" />
                                    <x-textarea col="12" name="masalah_penyebab" label="Penyebab" />
                                </div>
                            </details>
                        </div>
                        @endbind
                        <x-action :model="new \App\Models\Masalah" :action="['save']" />
                    </x-form>
                </div>
            </div>
        </div>
    </div>
    <script>
    function escAi(s){return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');}
    function renderAiSummary(text){
        const lines = String(text || '').split('\n').map(l => l.trim()).filter(Boolean);
        if(!lines.length) return '<p class="text-[13px]">Gagal meringkas.</p>';
        let html = '<div class="flex flex-col gap-1.5 text-[13px] leading-relaxed">';
        for(const ln of lines){
            const t = escAi(ln.replace(/^[-•]\s*/, ''));
            if(/^total:/i.test(t)){
                html += '<div class="flex items-center gap-2 rounded-lg bg-primary px-3 py-2 font-bold text-white"><span class="material-symbols-outlined text-[18px]">summarize</span><span>' + t + '</span></div>';
            } else if(/^action:?$/i.test(t)){
                html += '<p class="mt-1 text-[11px] font-bold uppercase tracking-wider text-success">Action Plan</p>';
            } else if(/^(\d+)[.)]\s/.test(t)){
                const m = t.match(/^(\d+)[.)]\s*(.*)$/);
                html += '<div class="flex items-start gap-2 rounded-lg border border-success/30 bg-success/10 px-2.5 py-1.5"><span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-success text-[11px] font-bold text-white">' + m[1] + '</span><span>' + m[2] + '</span></div>';
            } else if(/^mendesak/i.test(t)){
                html += '<div class="flex items-start gap-2 rounded-lg border border-error/30 bg-error/10 px-2.5 py-1.5"><span class="material-symbols-outlined text-[16px] text-error">warning</span><span>' + t + '</span></div>';
            } else {
                html += '<div class="flex items-start gap-2 px-1"><span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-primary"></span><span>' + t + '</span></div>';
            }
        }
        return html + '</div>';
    }
    async function aiSummary() {
        const box = document.getElementById('aiBox'), btn = document.getElementById('aiBtn');
        box.classList.remove('hidden'); box.innerHTML = '<p class="text-[13px]">Meringkas...</p>'; btn.disabled = true;
        try {
            const r = await fetch('{{ moduleRoute('getSummary', ['id' => $model->field_primary]) }}', {headers: {'Accept': 'application/json'}});
            const j = await r.json();
            box.innerHTML = renderAiSummary(j.summary);
        } catch(e) { box.innerHTML = '<p class="text-[13px]">Gagal: ' + escAi(e.message) + '</p>'; }
        btn.disabled = false;
    }
    const savedAi = @json($aiSummary);
    if(savedAi){
        const box = document.getElementById('aiBox');
        box.classList.remove('hidden');
        box.innerHTML = renderAiSummary(savedAi);
    }
    </script>
</x-layouts::app>
