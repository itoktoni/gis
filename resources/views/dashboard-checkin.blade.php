<x-layouts::app title="Dashboard">
    <div>
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-bold text-on-surface">Dashboard Kehadiran</h2>
                <p class="text-sm text-on-surface-variant">Ringkasan check-in Anda • Target {{ $target }}x/hari kerja</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('checkin.ios') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-lg border border-primary text-primary px-4 py-2 text-sm font-semibold hover:bg-primary/10">
                    <span class="material-symbols-outlined text-lg">photo_camera</span>
                    Check-In via Web (iOS)
                </a>
                <a href="{{ route('checkin-report.getTable') }}" wire:navigate class="inline-flex items-center gap-2 rounded-lg bg-primary text-on-primary px-4 py-2 text-sm font-semibold hover:bg-primary/90">
                    <span class="material-symbols-outlined text-lg">fact_check</span>
                    Report Check-In
                </a>
            </div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-5">
            <div class="bg-surface-container-lowest border border-outline-variant rounded-xl p-5">
                <p class="text-xs font-semibold text-on-surface-variant uppercase">Hari Ini</p>
                <p class="text-2xl font-bold text-primary">{{ $todayCount }}<span class="text-sm font-normal text-on-surface-variant"> check-in</span></p>
                <p class="text-xs text-on-surface-variant">{{ $todayValid }} valid</p>
            </div>
            <div class="bg-surface-container-lowest border border-outline-variant rounded-xl p-5">
                <p class="text-xs font-semibold text-on-surface-variant uppercase">Bulan Ini</p>
                <p class="text-2xl font-bold">{{ $monthTotal }}<span class="text-sm font-normal text-on-surface-variant"> total</span></p>
                <p class="text-xs text-on-surface-variant">{{ $monthValid }} valid</p>
            </div>
            <div class="bg-surface-container-lowest border border-outline-variant rounded-xl p-5">
                <p class="text-xs font-semibold text-on-surface-variant uppercase">Hari Hadir</p>
                <p class="text-2xl font-bold">{{ $hariHadir }}<span class="text-sm font-normal text-on-surface-variant"> hari</span></p>
                <p class="text-xs text-on-surface-variant">bulan berjalan</p>
            </div>
            <div class="bg-surface-container-lowest border border-outline-variant rounded-xl p-5">
                <p class="text-xs font-semibold text-on-surface-variant uppercase">Hari Penuh</p>
                <p class="text-2xl font-bold text-success">{{ $hariPenuh }}<span class="text-sm font-normal text-on-surface-variant"> hari</span></p>
                <p class="text-xs text-on-surface-variant">≥ {{ $target }}x valid/hari</p>
            </div>
        </div>

        <x-card label="Check-In Terakhir" :noGrid="true">
            @if($recent->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full text-sm min-w-[560px]">
                    <thead>
                        <tr class="text-left text-xs text-on-surface-variant uppercase border-b border-outline-variant">
                            <th class="pb-3 pr-4">Waktu</th>
                            <th class="pb-3 pr-4">Status</th>
                            <th class="pb-3">Alamat / Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recent as $row)
                        <tr class="border-b border-outline-variant/50">
                            <td class="py-2 pr-4 font-medium whitespace-nowrap">{{ $row->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="py-2 pr-4">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold {{ $row->status === 'valid' ? 'bg-green-100 text-green-700' : ($row->status === 'fake' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') }}">{{ ucfirst($row->status) }}</span>
                            </td>
                            <td class="py-2 text-on-surface-variant">{{ $row->address ?? $row->checkin_keterangan ?? '-' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('checkin-report.getTable') }}" wire:navigate class="inline-flex items-center gap-2 rounded-lg border border-outline-variant px-4 py-2 text-sm font-semibold hover:bg-surface-container">
                    <span class="material-symbols-outlined text-lg">list</span> Lihat Semua
                </a>
                <a href="{{ route('checkin-report.getSummary') }}" wire:navigate class="inline-flex items-center gap-2 rounded-lg border border-outline-variant px-4 py-2 text-sm font-semibold hover:bg-surface-container">
                    <span class="material-symbols-outlined text-lg">summarize</span> Summary
                </a>
            </div>
            @else
            <div class="text-center py-8 text-on-surface-variant">
                <span class="material-symbols-outlined text-4xl mb-2 block">fact_check</span>
                <p class="text-sm mb-3">Belum ada check-in.</p>
                <a href="{{ route('checkin-report.getTable') }}" wire:navigate class="inline-flex items-center gap-2 rounded-lg bg-primary text-on-primary px-4 py-2 text-sm font-semibold">Buka Report Check-In</a>
            </div>
            @endif
        </x-card>
    </div>
</x-layouts::app>
