<x-layouts::app>
    <x-breadcrumb :items="[['url' => '/dashboard', 'label' => 'Home'], ['url' => '', 'label' => moduleLabel()]]" />
    <div class="content mt-4 lg:mt-0">
        <form method="GET" class="flex flex-wrap items-end gap-2 mb-4">
            <div>
                <label class="font-body-sm text-body-sm font-bold text-on-surface-variant block mb-1">Bulan</label>
                <select name="bulan" class="h-12 px-4 bg-white border border-outline-variant rounded-lg font-body-sm">
                    @foreach ($bulanOptions as $value => $label)
                    <option value="{{ $value }}" @selected($bulan === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="h-12 px-5 rounded-lg bg-primary text-on-primary font-bold font-body-sm">Filter</button>
            <a href="{{ route('bbm-pengambilan.getCreate') }}" class="h-12 px-5 inline-flex items-center rounded-lg bg-primary-container text-on-primary-container font-bold font-body-sm">Catat Pengambilan</a>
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

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-4">
            <div class="rounded-xl bg-surface-container px-4 py-3">
                <p class="text-[11px] text-on-surface-variant uppercase tracking-wide">Total Jatah</p>
                <p class="text-xl font-bold text-primary">{{ number_format($totalJatah, 0, ',', '.') }} <span class="text-xs font-normal">liter</span></p>
            </div>
            <div class="rounded-xl bg-surface-container px-4 py-3">
                <p class="text-[11px] text-on-surface-variant uppercase tracking-wide">Terpakai</p>
                <p class="text-xl font-bold text-on-surface">{{ number_format($totalTerpakai, 1, ',', '.') }} <span class="text-xs font-normal">liter</span></p>
            </div>
            <div class="rounded-xl bg-surface-container px-4 py-3">
                <p class="text-[11px] text-on-surface-variant uppercase tracking-wide">Sisa</p>
                <p class="text-xl font-bold text-on-surface">{{ number_format($totalSisa, 1, ',', '.') }} <span class="text-xs font-normal">liter</span></p>
            </div>
        </div>

        @php
            $currentSort = request('sort.0', '');
            $sortField = str_replace(':desc','',str_replace(':asc','',$currentSort));
            $sortDir = str_contains($currentSort, ':desc') ? 'desc' : 'asc';
            $sortCols = array_values(array_filter($model::$sortColumns, fn ($c) => ! in_array($c, ['bbm_kendaraan_plat', 'bbm_kendaraan_jatah'])));
        @endphp

        <x-table>
            <x-slot:head>
                <x-table-sort field="bbm_kendaraan_plat" label="No Plat" :sortField="$sortField" :sortDir="$sortDir" />
                <th>User</th>
                <x-table-sort field="bbm_kendaraan_jatah" label="Jatah (L)" :sortField="$sortField" :sortDir="$sortDir" />
                <th>Terpakai (L)</th>
                <th>Sisa (L)</th>
                @foreach ($sortCols as $column)
                <x-table-sort field="{{ $column }}" label="{{ formatLabel($column) }}" :sortField="$sortField" :sortDir="$sortDir" />
                @endforeach
                <th>Actions</th>
            </x-slot:head>

            <x-slot:body>
                @foreach($data as $table)
                <tr>
                    <td class="font-medium">{{ $table->bbm_kendaraan_plat }}</td>
                    <td>{{ $table->nama_tampil }}</td>
                    <td class="font-bold">{{ $table->jatah_label }}</td>
                    <td>{{ number_format($table->terpakaiBulan($bulan), 1, ',', '.') }}</td>
                    <td class="{{ $table->bbm_kendaraan_unlimited ? 'font-bold text-primary' : ($table->sisaBulan($bulan) <= 0 ? 'font-bold text-error' : 'font-bold text-primary') }}">
                        {{ $table->bbm_kendaraan_unlimited ? '∞' : number_format($table->sisaBulan($bulan), 1, ',', '.') }}
                    </td>
                    @foreach ($sortCols as $column)
                    <td>{{ $table->$column }}</td>
                    @endforeach
                    <td>
                        <a href="{{ route('bbm-kendaraan.getUpdate', ['id' => $table->field_primary]) }}" class="text-primary underline">Edit</a>
                    </td>
                </tr>
                @endforeach
            </x-slot:body>

            <x-slot:mobile>
                <div class="p-3 space-y-3">
                    @foreach($data as $table)
                    <div class="border border-outline-variant rounded-xl p-4 bg-surface-container-lowest shadow-sm" data-id="{{ $table->field_primary }}">
                        <p class="text-sm font-bold text-on-surface truncate mb-1">{{ $table->bbm_kendaraan_plat }}</p>
                        <p class="text-xs text-on-surface-variant mb-3">{{ $table->nama_tampil }}</p>
                        <div class="grid grid-cols-3 gap-3 mb-3">
                            <div>
                                <p class="text-[10px] text-on-surface-variant uppercase tracking-wide mb-0.5">Jatah</p>
                                <p class="text-xs font-bold text-primary">{{ $table->jatah_label }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] text-on-surface-variant uppercase tracking-wide mb-0.5">Terpakai</p>
                                <p class="text-xs font-medium text-on-surface">{{ number_format($table->terpakaiBulan($bulan), 1, ',', '.') }} L</p>
                            </div>
                            <div>
                                <p class="text-[10px] text-on-surface-variant uppercase tracking-wide mb-0.5">Sisa</p>
                                <p class="text-xs font-bold {{ $table->bbm_kendaraan_unlimited ? 'text-primary' : ($table->sisaBulan($bulan) <= 0 ? 'text-error' : 'text-primary') }}">{{ $table->bbm_kendaraan_unlimited ? '∞' : number_format($table->sisaBulan($bulan), 1, ',', '.').' L' }}</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3 mb-3">
                            <div><p class="text-[10px] text-on-surface-variant uppercase mb-0.5">Sewa / COP</p><p class="text-xs font-medium">{{ $table->bbm_kendaraan_status ?? '-' }}</p></div>
                            <div><p class="text-[10px] text-on-surface-variant uppercase mb-0.5">Jenis</p><p class="text-xs font-medium">{{ ucfirst($table->bbm_kendaraan_jenis) }}</p></div>
                            <div><p class="text-[10px] text-on-surface-variant uppercase mb-0.5">Type</p><p class="text-xs font-medium">{{ $table->bbm_kendaraan_type ?? '-' }}</p></div>
                        </div>
                        <div class="pt-2 border-t border-outline-variant/50">
                            <a href="{{ route('bbm-kendaraan.getUpdate', ['id' => $table->field_primary]) }}" class="text-primary underline text-xs">Edit kendaraan</a>
                        </div>
                    </div>
                    @endforeach
                </div>
            </x-slot:mobile>
        </x-table>

        <x-pagination :paginator="$data" />
    </div>

    <input type="hidden" class="module" value="{{ Str::beforeLast(request()->route()->uri(), '/') }}">
    <script src="/js/table.js"></script>
    <script>initTable('{{ $sortField }}', '{{ $sortDir }}');</script>
</x-layouts::app>
