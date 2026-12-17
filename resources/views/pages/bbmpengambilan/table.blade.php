<?php /** @var App\Models\BbmPengambilan $table */ ?>

<x-layouts::app>
    <x-breadcrumb :items="[['url' => '/dashboard', 'label' => 'Home'], ['url' => '', 'label' => moduleLabel()]]" />
    <div class="content mt-4 lg:mt-0">
        <form method="GET" class="flex flex-wrap items-end gap-2 mb-4">
            <div>
                <label class="font-body-sm text-body-sm font-bold text-on-surface-variant block mb-1">Bulan</label>
                <select name="bulan" class="h-12 px-4 bg-white border border-outline-variant rounded-lg font-body-sm">
                    <option value="">Semua bulan</option>
                    @foreach ($bulanOptions as $value => $label)
                    <option value="{{ $value }}" @selected(request('bulan') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="h-12 px-5 rounded-lg bg-primary text-on-primary font-bold font-body-sm">Filter</button>
            <a href="{{ moduleRoute('getCreate') }}" class="h-12 px-5 inline-flex items-center rounded-lg bg-primary-container text-on-primary-container font-bold font-body-sm">Catat Pengambilan</a>
        </form>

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
                <th>Kendaraan</th>
                <th>User</th>
                <th>Struk</th>
                @foreach ($model::$sortColumns as $column)
                <x-table-sort field="{{ $column }}" label="{{ formatLabel($column) }}" :sortField="$sortField" :sortDir="$sortDir" />
                @endforeach
            </x-slot:head>

            <x-slot:body>
                @foreach($data as $table)
                <tr>
                    <x-table-row-checkbox :model="$model" :value="$table->field_primary" />
                    <x-table-action :model="$model" :id="$table->field_primary" />
                    <td class="font-medium">{{ $table->hasKendaraan?->bbm_kendaraan_plat ?? '-' }}</td>
                    <td>{{ $table->hasUser?->name ?? $table->hasKendaraan?->nama_tampil ?? '-' }}</td>
                    <td>
                        @if($table->struk_url)
                        <a href="{{ $table->struk_url }}" target="_blank" class="text-primary underline">Lihat</a>
                        @else
                        <span class="text-error">Belum ada</span>
                        @endif
                    </td>
                    @foreach ($model::$sortColumns as $column)
                    <td>
                        @if($column === 'bbm_pengambilan_tanggal')
                            {{ $table->$column?->format('d/m/Y') }}
                        @elseif($column === 'bbm_pengambilan_status')
                            <span class="px-2 py-0.5 rounded text-[11px] {{ $table->$column === 'diverifikasi' ? 'bg-green-100 text-green-800' : ($table->$column === 'ditolak' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800') }}">{{ $table->status_label }}</span>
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
                        <p class="text-sm font-bold text-on-surface truncate mb-1">{{ $table->hasKendaraan?->bbm_kendaraan_plat ?? '-' }}</p>
                        <p class="text-xs text-on-surface-variant mb-3">{{ $table->hasUser?->name ?? $table->hasKendaraan?->nama_tampil ?? '-' }}</p>
                        <div class="grid grid-cols-2 gap-3 mb-3">
                            <div>
                                <p class="text-[10px] text-on-surface-variant uppercase tracking-wide mb-0.5">Tanggal</p>
                                <p class="text-xs font-medium text-on-surface">{{ $table->bbm_pengambilan_tanggal?->format('d/m/Y') }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] text-on-surface-variant uppercase tracking-wide mb-0.5">Liter</p>
                                <p class="text-xs font-medium text-primary">{{ $table->bbm_pengambilan_liter }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] text-on-surface-variant uppercase tracking-wide mb-0.5">Status</p>
                                <p class="text-xs font-medium text-on-surface">{{ $table->status_label }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] text-on-surface-variant uppercase tracking-wide mb-0.5">Struk</p>
                                <p class="text-xs font-medium">
                                    @if($table->struk_url)<a href="{{ $table->struk_url }}" target="_blank" class="text-primary underline">Lihat struk</a>@else<span class="text-error">Belum ada</span>@endif
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center justify-between pt-2 border-t border-outline-variant/50">
                            <span class="text-[9px] font-mono text-on-surface-variant bg-surface-container px-2 py-0.5 rounded">{{ $table->field_primary }}</span>
                            <div class="flex gap-1" onclick="event.stopPropagation()">
                                <x-table-action :model="$model" :id="$table->field_primary" />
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

    <input type="hidden" class="module" value="{{ Str::beforeLast(request()->route()->uri(), '/') }}">
    <script src="/js/table.js"></script>
    <script>initTable('{{ $sortField }}', '{{ $sortDir }}');</script>
</x-layouts::app>
