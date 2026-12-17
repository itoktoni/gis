<?php /** @var App\Models\Agenda $table */ ?>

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
                <th>Status</th>
                @foreach ($model::$sortColumns as $column)
                <x-table-sort field="{{ $column }}" label="{{ formatLabel($column) }}" :sortField="$sortField" :sortDir="$sortDir" />
                @endforeach
                <th>Hari / Jam</th>
                <th>Tempat</th>
            </x-slot:head>

            <x-slot:body>
                @foreach($data as $table)
                <tr>
                    <x-table-row-checkbox :model="$model" :value="$table->field_primary" />
                    <x-table-action :model="$model" :id="$table->field_primary" />
                    <td>
                        <span class="px-2 py-0.5 rounded text-[11px] {{ $table->agenda_aktif ? 'bg-green-100 text-green-800' : 'bg-surface-container text-on-surface-variant' }}">
                            {{ $table->agenda_aktif ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    @foreach ($model::$sortColumns as $column)
                    <td>{{ $column === 'agenda_tanggal' ? $table->$column?->format('d/m/Y') : $table->$column }}</td>
                    @endforeach
                    <td>{{ trim(($table->agenda_hari ?? '').' '.($table->agenda_jam ?? '')) ?: '-' }}</td>
                    <td>{{ $table->agenda_tempat ?? '-' }}</td>
                </tr>
                @endforeach
            </x-slot:body>

            <x-slot:mobile>
                <x-table-mobile-select :model="$model" :total="$data"/>
                <div class="p-3 space-y-3" id="mBody">
                    @foreach($data as $table)
                    <div class="border border-outline-variant rounded-xl p-4 bg-surface-container-lowest shadow-sm" data-id="{{ $table->field_primary }}">
                        <p class="text-sm font-bold text-on-surface truncate mb-1">{{ $table->agenda_judul }}</p>
                        <p class="text-xs text-on-surface-variant mb-3">{{ $table->agenda_aktif ? 'Aktif' : 'Nonaktif' }} · {{ $table->agenda_tanggal?->format('d/m/Y') }}</p>
                        <div class="grid grid-cols-2 gap-3 mb-3">
                            <div><p class="text-[10px] text-on-surface-variant uppercase mb-0.5">Urutan</p><p class="text-xs font-medium">{{ $table->agenda_urutan }}</p></div>
                            <div><p class="text-[10px] text-on-surface-variant uppercase mb-0.5">Hari / Jam</p><p class="text-xs font-medium">{{ trim(($table->agenda_hari ?? '').' '.($table->agenda_jam ?? '')) ?: '-' }}</p></div>
                            <div><p class="text-[10px] text-on-surface-variant uppercase mb-0.5">Tempat</p><p class="text-xs font-medium">{{ $table->agenda_tempat ?? '-' }}</p></div>
                            <div><p class="text-[10px] text-on-surface-variant uppercase mb-0.5">Tag</p><p class="text-xs font-medium">{{ $table->agenda_tag ?? '-' }}</p></div>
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
