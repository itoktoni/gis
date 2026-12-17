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
            <div>
                <label class="font-body-sm text-body-sm font-bold text-on-surface-variant block mb-1">Status</label>
                <select name="status" class="h-12 px-4 bg-white border border-outline-variant rounded-lg font-body-sm">
                    <option value="">Semua status</option>
                    @foreach ($statusOptions as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="h-12 px-5 rounded-lg bg-primary text-on-primary font-bold font-body-sm">Filter</button>
        </form>

        <x-table>
            <x-slot:head>
                <th>No</th>
                <th>Tanggal</th>
                <th>Kendaraan</th>
                <th>User</th>
                <th>Liter</th>
                <th>Status</th>
                <th>Struk</th>
                <th>Actions</th>
            </x-slot:head>

            <x-slot:body>
                @forelse ($data as $i => $table)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $table->bbm_pengambilan_tanggal?->format('d/m/Y') }}</td>
                    <td class="font-medium">{{ $table->hasKendaraan?->bbm_kendaraan_plat ?? '-' }}</td>
                    <td>{{ $table->hasUser?->name ?? $table->hasKendaraan?->nama_tampil ?? '-' }}</td>
                    <td>{{ $table->bbm_pengambilan_liter }}</td>
                    <td><span class="px-2 py-0.5 rounded text-[11px] {{ $table->bbm_pengambilan_status === 'diverifikasi' ? 'bg-green-100 text-green-800' : ($table->bbm_pengambilan_status === 'ditolak' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800') }}">{{ $table->status_label }}</span></td>
                    <td>
                        @if($table->struk_url)
                        <a href="{{ $table->struk_url }}" target="_blank" class="text-primary underline">Lihat</a>
                        @else <span class="text-error">Belum ada</span> @endif
                    </td>
                    <td>
                        <div class="flex gap-2">
                            <a href="{{ route('bbm-verifikasi.getVerify', ['id' => $table->field_primary]) }}" class="text-primary underline">Verifikasi</a>
                            @if($table->bbm_pengambilan_bukti_pdf)
                            <a href="{{ route('bbm-verifikasi.getExportPdf', ['id' => $table->field_primary]) }}" class="text-primary underline">PDF</a>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center text-on-surface-variant py-6">Tidak ada pengambilan BBM.</td></tr>
                @endforelse
            </x-slot:body>

            <x-slot:mobile>
                <div class="p-3 space-y-3">
                    @forelse ($data as $table)
                    <div class="border border-outline-variant rounded-xl p-4 bg-surface-container-lowest shadow-sm">
                        <p class="text-sm font-bold text-on-surface truncate mb-1">{{ $table->hasKendaraan?->bbm_kendaraan_plat ?? '-' }}</p>
                        <p class="text-xs text-on-surface-variant mb-3">{{ $table->hasUser?->name ?? '-' }} · {{ $table->bbm_pengambilan_tanggal?->format('d/m/Y') }}</p>
                        <div class="grid grid-cols-3 gap-3 mb-3">
                            <div><p class="text-[10px] text-on-surface-variant uppercase mb-0.5">Liter</p><p class="text-xs font-bold text-primary">{{ $table->bbm_pengambilan_liter }}</p></div>
                            <div><p class="text-[10px] text-on-surface-variant uppercase mb-0.5">Status</p><p class="text-xs font-medium">{{ $table->status_label }}</p></div>
                        </div>
                        <div class="flex gap-3 text-xs">
                            <a href="{{ route('bbm-verifikasi.getVerify', ['id' => $table->field_primary]) }}" class="text-primary underline">Verifikasi</a>
                            @if($table->bbm_pengambilan_bukti_pdf)
                            <a href="{{ route('bbm-verifikasi.getExportPdf', ['id' => $table->field_primary]) }}" class="text-primary underline">PDF</a>
                            @endif
                        </div>
                    </div>
                    @empty
                    <div class="p-4 text-center text-on-surface-variant text-sm">Tidak ada pengambilan BBM.</div>
                    @endforelse
                </div>
            </x-slot:mobile>
        </x-table>

        <x-pagination :paginator="$data" />
    </div>
</x-layouts::app>
