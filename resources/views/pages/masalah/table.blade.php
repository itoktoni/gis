<?php /** @var App\Models\Masalah $table */ ?>

<x-layouts::app>
    <x-breadcrumb :items="[['url' => '/dashboard', 'label' => 'Home'], ['url' => '', 'label' => moduleLabel()]]" />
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

        {{-- Ringkasan --}}
        <x-card label="Ringkasan" :noGrid="true">
            <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                <div class="rounded-xl bg-surface-container px-4 py-3">
                    <p class="text-[10px] uppercase tracking-wide text-on-surface-variant">Terbuka</p>
                    <p class="text-lg font-bold text-error">{{ $data->where('masalah_status', 'open')->count() }} laporan</p>
                </div>
                <div class="rounded-xl bg-surface-container px-4 py-3">
                    <p class="text-[10px] uppercase tracking-wide text-on-surface-variant">Diproses</p>
                    <p class="text-lg font-bold text-warning">{{ $data->where('masalah_status', 'proses')->count() }} laporan</p>
                </div>
                <div class="rounded-xl bg-surface-container px-4 py-3">
                    <p class="text-[10px] uppercase tracking-wide text-on-surface-variant">Selesai</p>
                    <p class="text-lg font-bold text-success">{{ $data->where('masalah_status', 'selesai')->count() }} laporan</p>
                </div>
            </div>
        </x-card>

        {{-- Table --}}
        @php
            $currentSort = request('sort.0', '');
            $sortField = str_replace(':desc','',str_replace(':asc','',$currentSort));
            $sortDir = str_contains($currentSort, ':desc') ? 'desc' : 'asc';
            $badge = [
                'open' => 'bg-red-100 text-red-700',
                'proses' => 'bg-amber-100 text-amber-700',
                'selesai' => 'bg-green-100 text-green-700',
            ];
        @endphp

        <x-table>
            <x-slot:head>
                <x-table-checkbox :model="$model" onchange="toggleAll(this)" />
                <th>Actions</th>
                <th>Tanggal</th>
                <th>PT / Kebun</th>
                <th>Permasalahan</th>
                <th>Status</th>
            </x-slot:head>

            <x-slot:body>
                @foreach($data as $table)
                <tr>
                    <x-table-row-checkbox :model="$model" :value="$table->field_primary" />
                    <x-table-action :model="$model" :id="$table->field_primary" />
                    <td class="whitespace-nowrap">{{ $table->masalah_tanggal?->format('d/m/Y') ?? '-' }}</td>
                    <td>
                        <span class="font-semibold">{{ $table->hasKebun?->kebun_nama ?? '-' }}</span>
                        @if($table->hasKebun?->hasDistrik)<span class="block text-[10px] text-on-surface-variant">{{ $table->hasKebun->hasDistrik->distrik_kode }} • {{ $table->hasKebun->kebun_kabupaten }}</span>@endif
                    </td>
                    <td class="max-w-md">
                        <div class="flex items-start gap-3">
                            @if($table->masalah_file)
                            <img src="{{ $table->file_url }}" data-full="{{ $table->file_url }}" class="photo-thumb w-14 h-14 rounded-lg object-cover border border-outline-variant cursor-zoom-in hover:ring-2 hover:ring-primary/30 transition-all" alt="Foto" loading="lazy" data-cap-kebun="{{ $table->hasKebun?->kebun_nama ?? '-' }}" data-cap-date="{{ $table->masalah_tanggal?->format('d/m/Y') ?? '-' }}" data-cap-status="{{ $table->status_label }}" data-cap-desc="{{ $table->masalah_permasalahan }}">
                            @endif
                            <div class="min-w-0">
                                <p class="font-medium">{{ \Illuminate\Support\Str::limit($table->masalah_permasalahan, 80) }}</p>
                                @if($table->masalah_rtl)<p class="text-[11px] text-on-surface-variant mt-0.5">RTL: {{ \Illuminate\Support\Str::limit($table->masalah_rtl, 80) }}</p>@endif
                            </div>
                        </div>
                    </td>
                    <td><span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $badge[$table->masalah_status] ?? $badge['open'] }}">{{ $table->status_label }}</span></td>
                </tr>
                @endforeach
            </x-slot:body>

            <x-slot:mobile>
                <x-table-mobile-select :model="$model" :total="$data"/>
                <div class="px-3 pt-3">
                    <label class="text-[10px] uppercase tracking-wide text-on-surface-variant">Urutkan</label>
                    <select id="mobileSort" class="mt-1 w-full rounded-lg border border-outline-variant bg-surface-container-lowest px-3 py-2 text-sm text-on-surface" onchange="mobileSort(this.value)">
                        <option value="">Default (terbaru)</option>
                        @foreach ($model::$sortColumns as $column)
                        <option value="{{ $column }}:desc" @selected($currentSort === $column.':desc')>{{ formatLabel($column) }} (terbaru ↓)</option>
                        <option value="{{ $column }}:asc" @selected($currentSort === $column.':asc')>{{ formatLabel($column) }} (terlama ↑)</option>
                        @endforeach
                    </select>
                </div>
                <div class="p-3 space-y-3" id="mBody">
                    @foreach($data as $table)
                    <div class="border border-outline-variant rounded-xl p-4 bg-surface-container-lowest shadow-sm" data-id="{{ $table->field_primary }}">
                        @if($table->masalah_file)
                        <img src="{{ $table->file_url }}" data-full="{{ $table->file_url }}" class="photo-thumb block mb-3 w-full h-40 rounded-lg object-cover border border-outline-variant cursor-zoom-in" alt="Foto" loading="lazy" data-cap-kebun="{{ $table->hasKebun?->kebun_nama ?? '-' }}" data-cap-date="{{ $table->masalah_tanggal?->format('d/m/Y') ?? '-' }}" data-cap-status="{{ $table->status_label }}" data-cap-desc="{{ $table->masalah_permasalahan }}">
                        @endif
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <p class="text-sm font-bold text-on-surface truncate">{{ $table->hasKebun?->kebun_nama ?? '-' }}</p>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold shrink-0 {{ $badge[$table->masalah_status] ?? $badge['open'] }}">{{ $table->status_label }}</span>
                        </div>
                        <p class="text-[11px] text-on-surface-variant mb-2">{{ $table->masalah_tanggal?->format('d M Y') }}</p>
                        <p class="text-xs text-on-surface mb-1">{{ $table->masalah_permasalahan }}</p>
                        @if($table->masalah_rtl)<p class="text-[11px] text-on-surface-variant">RTL: {{ $table->masalah_rtl }}</p>@endif
                        <div class="flex items-center justify-end pt-2 mt-2 border-t border-outline-variant/50">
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

        <div class="h-16"></div>
    </div>

    <input type="hidden" class="module" value="{{ Str::beforeLast(request()->route()->uri(), '/') }}">
    <script src="/js/table.js"></script>
    <script>initTable('{{ $sortField }}', '{{ $sortDir }}');</script>
    <script>
        function mobileSort(value) {
            if (!value) {
                window.currentSortField = '';
                window.currentSortDir = 'asc';
            } else {
                var parts = value.split(':');
                window.currentSortField = parts[0];
                window.currentSortDir = parts[1] === 'desc' ? 'desc' : 'asc';
            }
            window.buildUrl();
        }
    </script>

    {{-- PhotoSwipe lightbox — sama seperti halaman check-in report --}}
    <link rel="stylesheet" href="{{ asset('vendor/photoswipe/photoswipe.css') }}">
    <style>
        .pswp__custom-caption {
            position: absolute; left: 0; right: 0; bottom: 0; z-index: 160;
            padding: 16px 18px 14px; color: #fff; font-size: 13px; line-height: 1.55;
            background: linear-gradient(to top, rgba(0,0,0,.85), rgba(0,0,0,.4) 65%, transparent);
            pointer-events: none; text-align: left;
        }
        .pswp__custom-caption b { font-size: 14px; }
    </style>
    <script src="{{ asset('vendor/photoswipe/photoswipe.umd.min.js') }}"></script>
    <script src="{{ asset('vendor/photoswipe/photoswipe-lightbox.umd.min.js') }}"></script>
    <script>
        (function () {
            if (window.__masalahPswpInit) return;
            window.__masalahPswpInit = true;

            function esc(s) {
                var d = document.createElement('div');
                d.textContent = (s == null ? '' : String(s));
                return d.innerHTML;
            }

            function captionHtml(cap) {
                return '<div><b>' + esc(cap.kebun) + '</b> &nbsp;&middot;&nbsp; ' + esc(cap.date) + ' &nbsp;&middot;&nbsp; Status: ' + esc(cap.status) + '</div>'
                    + '<div style="opacity:.9">' + esc(cap.desc) + '</div>';
            }

            function collect() {
                var all = Array.prototype.slice.call(document.querySelectorAll('img.photo-thumb[data-full]'));
                var groups = {};
                all.forEach(function (el) {
                    var url = el.getAttribute('data-full');
                    if (!url) return;
                    (groups[url] = groups[url] || []).push(el);
                });

                var items = [];
                var byUrl = {};
                Object.keys(groups).forEach(function (url) {
                    var els = groups[url];
                    var host = els[0], w = 0, h = 0, vis = null;
                    for (var i = 0; i < els.length; i++) {
                        if (els[i].naturalWidth) { host = els[i]; w = els[i].naturalWidth; h = els[i].naturalHeight; break; }
                    }
                    for (var j = 0; j < els.length; j++) {
                        var r = els[j].getBoundingClientRect();
                        if (r.width > 0 && r.height > 0) { vis = els[j]; break; }
                    }
                    var cap = {
                        kebun: host.getAttribute('data-cap-kebun') || '-',
                        date: host.getAttribute('data-cap-date') || '-',
                        status: host.getAttribute('data-cap-status') || '-',
                        desc: host.getAttribute('data-cap-desc') || ''
                    };
                    byUrl[url] = items.length;
                    items.push({
                        src: url,
                        w: w,
                        h: h,
                        msrc: url,
                        element: vis || host,
                        alt: cap.kebun + ' — ' + cap.date,
                        captionHtml: captionHtml(cap)
                    });
                });

                return { items: items, byUrl: byUrl };
            }

            var lightbox = null;
            function ensureLightbox() {
                if (lightbox) return lightbox;

                lightbox = new PhotoSwipeLightbox({
                    pswpModule: PhotoSwipe,
                    arrowKeys: true,
                    escKey: true,
                    returnFocus: true,
                    counter: true,
                    zoom: true,
                    wheelToZoom: true,
                    close: true,
                    preload: [1, 2]
                });

                lightbox.on('uiRegister', function () {
                    lightbox.pswp.ui.registerElement({
                        name: 'custom-caption',
                        className: 'pswp__custom-caption',
                        appendTo: 'wrapper',
                        order: 9,
                        onInit: function (el, pswp) {
                            var render = function () {
                                el.innerHTML = (pswp.currSlide && pswp.currSlide.data.captionHtml) || '';
                            };
                            pswp.on('change', render);
                            render();
                        }
                    });
                });

                return lightbox;
            }

            function open(url) {
                if (!url || !window.PhotoSwipe || !window.PhotoSwipeLightbox) return;
                var c = collect();
                if (!c.items.length) return;
                var idx = Object.prototype.hasOwnProperty.call(c.byUrl, url) ? c.byUrl[url] : 0;

                var need = c.items.filter(function (it) { return !it.w; });
                function go() { ensureLightbox().loadAndOpen(idx, c.items); }
                if (!need.length) { go(); return; }

                var pending = need.length;
                need.forEach(function (it) {
                    var im = new Image();
                    im.onload = im.onerror = function () {
                        it.w = im.naturalWidth || 1200;
                        it.h = im.naturalHeight || 1600;
                        if (--pending === 0) go();
                    };
                    im.src = it.src;
                });
            }

            document.addEventListener('click', function (e) {
                var t = e.target;
                if (!t || !t.closest) return;
                if (t.closest('a,button,input,label,select,textarea')) return;

                var thumb = t.closest('img.photo-thumb[data-full]');
                if (thumb && thumb.getAttribute('data-full')) {
                    open(thumb.getAttribute('data-full'));
                }
            });
        })();
    </script>
</x-layouts::app>
