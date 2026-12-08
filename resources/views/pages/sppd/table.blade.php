<?php /** @var App\Models\Sppd $model */ ?>

<x-layouts::app>
    <x-breadcrumb :items="[['url' => '/dashboard', 'label' => 'Home'], ['url' => '', 'label' => moduleLabel()]]" />
    <div class="content mt-4 lg:mt-0">
        <x-filter :per-page="25" :fields="$fields">
            <x-slot:advanced>
                @foreach ($fields as $key => $advance)
                <x-filter-item :label="$advance" :name="$key"/>
                @endforeach

                <x-button variant="primary" class="btn-block" onclick="applyAdvanced()">Apply</x-button>
                <x-button variant="soft" class="btn-block" onclick="resetAdvanced()">Reset</x-button>
            </x-slot:advanced>
        </x-filter>

        @php
            $currentSort = request('sort.0', '');
            $sortField = str_replace(':desc','',str_replace(':asc','',$currentSort));
            $sortDir = str_contains($currentSort, ':desc') ? 'desc' : 'asc';
        @endphp

        <x-table>
            <x-slot:head>
                <x-table-checkbox :model="$model" onchange="toggleAll(this)" />
                <th>Actions</th>
                <th>Peserta</th>
                @foreach ($model::$sortColumns as $column)
                <x-table-sort field="{{ $column }}" label="{{ formatLabel($column) }}" :sortField="$sortField" :sortDir="$sortDir" />
                @endforeach
            </x-slot:head>

            <x-slot:body>
                @foreach($data as $table)
                <tr>
                    <x-table-row-checkbox :model="$model" :value="$table->field_primary" />
                    <x-table-action :model="$model" :id="$table->field_primary">
                        @can('show', $model)
                        <a href="{{ moduleRoute('getShow', ['id' => $table->field_primary]) }}" title="Lihat Peserta" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-primary/10 text-primary hover:bg-primary/20 transition-colors">
                            <span class="material-symbols-outlined text-lg">visibility</span>
                        </a>
                        @endcan
                        @can('exportpdf', $model)
                        <a href="{{ moduleRoute('getExportPdf', ['id' => $table->field_primary]) }}" title="Export PDF" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-error/10 text-red-600 hover:bg-error/20 transition-colors">
                            <span class="material-symbols-outlined text-lg">picture_as_pdf</span>
                        </a>
                        @endcan
                    </x-table-action>
                    <td>{{ $table->hasPeserta->count() }} orang</td>
                    @foreach ($model::$sortColumns as $column)
                    <td>
                        @if(in_array($column, ['sppd_tanggal', 'sppd_tgl_berangkat', 'sppd_tgl_kembali']) && $table->$column)
                            {{ $table->$column->format('d/m/Y') }}
                        @else
                            {{ $table->$column }}
                        @endif
                    </td>
                    @endforeach
                </tr>
                @endforeach
            </x-slot:body>

            <x-slot:mobile>
                <x-table-mobile-select :model="$model" :total="$data"/>
                <div class="p-3 space-y-3" id="mBody">
                    @foreach($data as $table)
                    <div class="border border-outline-variant rounded-xl p-4 bg-surface-container-lowest shadow-sm" data-id="{{ $table->field_primary }}">
                        <p class="text-sm font-bold text-on-surface truncate mb-3">{{ $table->sppd_nomor }}</p>
                        <div class="grid grid-cols-2 gap-3 mb-3">
                            <div>
                                <p class="text-[10px] text-on-surface-variant uppercase tracking-wide mb-0.5">Tujuan</p>
                                <p class="text-xs font-medium text-primary truncate">{{ $table->sppd_tempat_tujuan }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] text-on-surface-variant uppercase tracking-wide mb-0.5">Berangkat</p>
                                <p class="text-xs font-medium text-primary truncate">{{ $table->sppd_tgl_berangkat?->format('d/m/Y') }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] text-on-surface-variant uppercase tracking-wide mb-0.5">Status</p>
                                <p class="text-xs font-medium text-primary truncate">{{ $table->sppd_status }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] text-on-surface-variant uppercase tracking-wide mb-0.5">Peserta</p>
                                <p class="text-xs font-medium text-primary truncate">{{ $table->hasPeserta->count() }} orang</p>
                            </div>
                        </div>
                        <div class="flex items-center justify-between pt-2 border-t border-outline-variant/50">
                            <span class="text-[9px] font-mono text-on-surface-variant bg-surface-container px-2 py-0.5 rounded">{{ $table->field_primary }}</span>
                            <div class="flex gap-1" onclick="event.stopPropagation()">
                                <a href="{{ moduleRoute('getShow', ['id' => $table->field_primary]) }}" class="btn btn-sm">Detail</a>
                                @can('exportpdf', $model)
                                <a href="{{ moduleRoute('getExportPdf', ['id' => $table->field_primary]) }}" title="Export PDF" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-error/10 text-red-600">
                                    <span class="material-symbols-outlined text-lg">picture_as_pdf</span>
                                </a>
                                @endcan
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </x-slot:mobile>

        </x-table>

        <x-pagination :paginator="$data" />
        <x-action :model="$model" :action="['create', 'delete']"/>

    </div>

    <input type="hidden" class="module" value="{{ Str::beforeLast(request()->route()->uri(), '/') }}" />
    <script src="/js/table.js"></script>
    <script>initTable('{{ $sortField }}', '{{ $sortDir }}');</script>
</x-layouts::app>
