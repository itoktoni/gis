<?php /** @var App\Models\SppdPeserta $pesertaModel */ ?>

<x-layouts::app>
    <x-breadcrumb :items="[['url' => '/dashboard', 'label' => 'Home'], ['url' => moduleRoute('getTable'), 'label' => moduleLabel()], ['url' => '', 'label' => 'Penyelesaian SPPD']]" />
    <div class="content mt-4 lg:mt-0">
        {{-- Filters --}}
        <x-filter :per-page="25" :fields="$fields">
            <x-slot:advanced>
                @foreach ($fields as $key => $advance)
                <x-filter-item :label="$advance" :name="$key"/>
                @endforeach

                <x-button variant="primary" class="btn-block" onclick="applyAdvanced()">Apply</x-button>
                <x-button variant="soft" class="btn-block" onclick="resetAdvanced()">Reset</x-button>
            </x-slot:advanced>
        </x-filter>

        {{-- Table --}}
        @php
            $currentSort = request('sort.0', '');
            $sortField = str_replace(':desc','',str_replace(':asc','',$currentSort));
            $sortDir = str_contains($currentSort, ':desc') ? 'desc' : 'asc';
            $badge = [
                'dinas' => 'bg-blue-100 text-blue-700',
                'lpj' => 'bg-amber-100 text-amber-700',
                'verified' => 'bg-green-100 text-green-700',
                'paid' => 'bg-green-600 text-white',
            ];
        @endphp

        <x-table>
            <x-slot:head>
                <th>Actions</th>
                <th>SPPD</th>
                <th>Peserta</th>
                <th>Biaya</th>
                @foreach ($pesertaModel::$sortColumns as $column)
                <x-table-sort field="{{ $column }}" label="{{ formatLabel($column) }}" :sortField="$sortField" :sortDir="$sortDir" />
                @endforeach
            </x-slot:head>

            <x-slot:body>
                @forelse($data as $p)
                <tr @class(['bg-green-50/60' => $p->sppd_peserta_status === 'verified'])>
                    <td class="whitespace-nowrap">
                        <div class="flex items-center gap-1">
                            @if(in_array($p->sppd_peserta_status, ['dinas', 'lpj']))
                            @can('lpj', $model)
                            <a href="{{ moduleRoute('getLpj', ['id' => $p->sppd_peserta_id]) }}" title="Isi Laporan + Action Plan" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-blue-600 text-white text-xs font-semibold hover:bg-blue-700 transition-colors">
                                <span class="material-symbols-outlined text-base">description</span><span>Laporan</span>
                            </a>
                            @endcan
                            @if($p->sppd_peserta_status === 'lpj')
                            @can('verify', $model)
                            <a href="{{ moduleRoute('getVerify', ['id' => $p->sppd_peserta_id]) }}" title="Periksa & verifikasi LPJ (Finance)" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-amber-500 text-white text-xs font-semibold hover:bg-amber-600 transition-colors">
                                <span class="material-symbols-outlined text-base">fact_check</span><span>Verifikasi</span>
                            </a>
                            @endcan
                            @endif
                            @elseif($p->sppd_peserta_status === 'verified')
                            @can('verify', $model)
                            <a href="{{ moduleRoute('getVerify', ['id' => $p->sppd_peserta_id]) }}" title="Verifikasi ulang" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-amber-100 text-amber-700 hover:bg-amber-200 transition-colors">
                                <span class="material-symbols-outlined text-lg">fact_check</span>
                            </a>
                            @endcan
                            @can('pay', $model)
                            <a href="{{ moduleRoute('getPay', ['id' => $p->sppd_peserta_id]) }}" title="Bayar (Finance) — Rp {{ number_format($p->sppd_peserta_biaya ?? $p->hitungBiaya(), 0, ',', '.') }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-green-600 text-white text-xs font-semibold hover:bg-green-700 transition-colors">
                                <span class="material-symbols-outlined text-base">payments</span><span>Bayar • Rp {{ number_format($p->sppd_peserta_biaya ?? $p->hitungBiaya(), 0, ',', '.') }}</span>
                            </a>
                            @else
                            <span class="text-xs text-on-surface-variant">Rp {{ number_format($p->sppd_peserta_biaya ?? $p->hitungBiaya(), 0, ',', '.') }} — menunggu finance verifikasi</span>
                            @endcan
                            @endif
                            <a href="{{ moduleRoute('getShow', ['id' => $p->sppd_peserta_id_sppd]) }}" title="Lihat detail" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-primary/10 text-primary hover:bg-primary/20 transition-colors">
                                <span class="material-symbols-outlined text-lg">visibility</span>
                            </a>
                        </div>
                    </td>
                    <td class="font-mono">{{ $p->hasSppd?->sppd_nomor }}-{{ $p->sppd_peserta_suffix }}</td>
                    <td>{{ $p->hasUser?->name }}</td>
                    <td class="text-right font-semibold whitespace-nowrap">Rp {{ number_format($p->sppd_peserta_biaya ?? $p->hitungBiaya(), 0, ',', '.') }}</td>
                    @foreach ($pesertaModel::$sortColumns as $column)
                    <td>
                        @if($column === 'sppd_peserta_status')
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $badge[$p->$column] ?? $badge['dinas'] }}">{{ \App\Enums\SppdStatusEnum::getDescription($p->$column) }}</span>
                        @elseif(in_array($column, ['sppd_peserta_tgl_berangkat']) && $p->$column)
                            {{ $p->$column->format('d/m/Y') }}
                        @else
                            {{ $p->$column }}
                        @endif
                    </td>
                    @endforeach
                </tr>
                @empty
                <tr><td colspan="8" class="text-center">Semua perjalanan dinas selesai — tidak ada yang perlu diselesaikan.</td></tr>
                @endforelse
            </x-slot:body>

            <x-slot:mobile>
                <div class="p-3 space-y-3" id="mBody">
                    @forelse($data as $p)
                    <div class="border rounded-xl p-4 shadow-sm {{ $p->sppd_peserta_status === 'verified' ? 'border-green-300 bg-green-50' : 'border-outline-variant bg-surface-container-lowest' }}" data-id="{{ $p->field_primary }}">
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <p class="text-sm font-bold text-on-surface truncate">{{ $p->hasSppd?->sppd_nomor }}-{{ $p->sppd_peserta_suffix }}</p>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold shrink-0 {{ $badge[$p->sppd_peserta_status] ?? $badge['dinas'] }}">{{ \App\Enums\SppdStatusEnum::getDescription($p->sppd_peserta_status) }}</span>
                        </div>
                        <div class="grid grid-cols-2 gap-3 mb-3">
                            <div>
                                <p class="text-[10px] text-on-surface-variant uppercase tracking-wide mb-0.5">Peserta</p>
                                <p class="text-xs font-medium text-primary truncate">{{ $p->hasUser?->name }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] text-on-surface-variant uppercase tracking-wide mb-0.5">Tanggal</p>
                                <p class="text-xs font-medium text-primary truncate">{{ $p->tanggalEfektif()[0]?->format('d/m/Y') }} s/d {{ $p->tanggalEfektif()[1]?->format('d/m/Y') }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] text-on-surface-variant uppercase tracking-wide mb-0.5">Biaya</p>
                                <p class="text-xs font-semibold text-primary truncate">Rp {{ number_format($p->sppd_peserta_biaya ?? $p->hitungBiaya(), 0, ',', '.') }}</p>
                            </div>
                        </div>
                        <div class="flex items-center justify-between pt-2 border-t border-outline-variant/50">
                            <span class="text-[9px] font-mono text-on-surface-variant bg-surface-container px-2 py-0.5 rounded">{{ $p->field_primary }}</span>
                            <div class="flex flex-wrap gap-1" onclick="event.stopPropagation()">
                                @if(in_array($p->sppd_peserta_status, ['dinas', 'lpj']))
                                @can('lpj', $model)
                                <a href="{{ moduleRoute('getLpj', ['id' => $p->sppd_peserta_id]) }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-blue-600 text-white text-xs font-semibold"><span class="material-symbols-outlined text-base">description</span><span>Laporan</span></a>
                                @endcan
                                @if($p->sppd_peserta_status === 'lpj')
                                @can('verify', $model)
                                <a href="{{ moduleRoute('getVerify', ['id' => $p->sppd_peserta_id]) }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-amber-500 text-white text-xs font-semibold"><span class="material-symbols-outlined text-base">fact_check</span><span>Verifikasi</span></a>
                                @endcan
                                @endif
                                @elseif($p->sppd_peserta_status === 'verified')
                                @can('pay', $model)
                                <a href="{{ moduleRoute('getPay', ['id' => $p->sppd_peserta_id]) }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-green-600 text-white text-xs font-semibold"><span class="material-symbols-outlined text-base">payments</span><span>Bayar</span></a>
                                @endcan
                                @endif
                                <a href="{{ moduleRoute('getShow', ['id' => $p->sppd_peserta_id_sppd]) }}" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-primary/10 text-primary"><span class="material-symbols-outlined text-lg">visibility</span></a>
                            </div>
                        </div>
                    </div>
                    @empty
                    <p class="p-4 text-center text-sm">Semua perjalanan dinas selesai.</p>
                    @endforelse
                </div>
            </x-slot:mobile>

        </x-table>

        <x-pagination :paginator="$data" />
    </div>

    <input type="hidden" class="module" value="{{ Str::beforeLast(request()->route()->uri(), '/') }}" />
    <script src="/js/table.js"></script>
    <script>initTable('{{ $sortField }}', '{{ $sortDir }}');</script>
</x-layouts::app>
