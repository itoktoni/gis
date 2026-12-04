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
                    <div id="aiBox" class="hidden rounded-xl border border-primary/30 bg-primary/10 p-3 text-[13px] whitespace-pre-line"></div>
                    @if(session('ai_summary'))<div class="rounded-xl border border-outline-variant/50 bg-surface-container-low p-3 text-[13px] whitespace-pre-line">{{ session('ai_summary') }}</div>@endif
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
                                @if($m->masalah_kondisi)<p class="text-[12px]"><strong>Kondisi:</strong> {{ $m->masalah_kondisi }}</p>@endif
                                @if($m->masalah_dampak)<p class="text-[12px]"><strong>Dampak:</strong> {{ $m->masalah_dampak }}</p>@endif
                                @if($m->masalah_penyebab)<p class="text-[12px]"><strong>Penyebab:</strong> {{ $m->masalah_penyebab }}</p>@endif
                                @if($m->masalah_rtl)<div class="mt-1 flex items-center gap-1.5 rounded-lg bg-surface-container-lowest border border-outline-variant/50 px-2 py-1 text-[12px]"><span class="material-symbols-outlined text-[16px] text-primary">task_alt</span><span><strong>RTL:</strong> {{ $m->masalah_rtl }}</span></div>@endif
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

                <div class="rounded-xl bg-surface-container-lowest p-4 shadow-sm sm:p-5">
                    <h3 class="mb-2 flex items-center gap-1.5 text-[14px] font-semibold text-primary"><span class="material-symbols-outlined text-[18px]">add_circle</span> Input Permasalahan</h3>
                    <x-form :model="new \App\Models\Masalah" action="/masalah/create">
                        <input type="hidden" name="masalah_id_kebun" value="{{ $model->field_primary }}" />
                        <input type="hidden" name="redirect" value="{{ request()->url() }}" />
                        @bind(null)
                        <div class="grid grid-cols-12 gap-5">
                            <x-input col="6" type="date" name="masalah_tanggal" label="Tanggal" :value="old('masalah_tanggal', date('Y-m-d'))" />
                            <x-select col="6" name="masalah_status" label="Status" :options="\App\Models\Masalah::statusOptions()" />
                            <x-input col="12" name="masalah_permasalahan" label="Permasalahan" />
                            <x-textarea col="12" name="masalah_kondisi" label="Kondisi" />
                            <x-textarea col="12" name="masalah_dampak" label="Dampak" />
                            <x-textarea col="12" name="masalah_penyebab" label="Penyebab" />
                            <x-textarea col="12" name="masalah_rtl" label="RTL" />
                        </div>
                        @endbind
                        <x-action :action="['save']" />
                    </x-form>
                </div>
            </div>
        </div>
    </div>
    <script>
    async function aiSummary() {
        const box = document.getElementById('aiBox'), btn = document.getElementById('aiBtn');
        box.classList.remove('hidden'); box.textContent = 'Meringkas...'; btn.disabled = true;
        try {
            const r = await fetch('{{ moduleRoute('getSummary', ['id' => $model->field_primary]) }}', {headers: {'Accept': 'application/json'}});
            const j = await r.json();
            box.textContent = j.summary || 'Gagal meringkas.';
        } catch(e) { box.textContent = 'Gagal: ' + e.message; }
        btn.disabled = false;
    }
    </script>
</x-layouts::app>
