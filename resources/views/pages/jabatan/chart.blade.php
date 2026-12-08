<?php /** @var array $tree */ ?>

<x-layouts::app>
    <x-breadcrumb :items="[['url' => '/dashboard', 'label' => 'Home'], ['url' => '', 'label' => 'Struktur Organisasi']]" />

    <div class="content mt-4 lg:mt-0">
        <div class="flex flex-wrap items-center gap-2 mb-4 no-print">
            <a href="{{ moduleRoute('getTable') }}" class="inline-flex h-10 items-center justify-center gap-1 rounded-lg border border-outline-variant px-4 text-sm font-semibold text-on-surface-variant hover:bg-surface-container">
                <span class="material-symbols-outlined text-xl">badge</span> Kelola Jabatan
            </a>
            <button type="button" onclick="window.print()" class="inline-flex h-10 items-center justify-center gap-1 rounded-lg bg-primary px-4 text-sm font-semibold text-white hover:brightness-110">
                <span class="material-symbols-outlined text-xl">print</span> Print Struktur
            </button>
            <span class="text-xs text-on-surface-variant ml-1">Klik node untuk melipat/membuka bawahan.</span>
        </div>

        @if(empty($tree))
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-5 text-sm no-print">
            Belum ada data jabatan. Tambahkan dulu di <a href="{{ moduleRoute('getTable') }}" class="underline font-semibold">Kelola Jabatan</a>,
            lalu tugaskan user ke posisi strukturalnya di menu Users.
        </div>
        @else
        <div id="orgchart-wrap" class="rounded-xl border border-outline-variant bg-surface-container-lowest overflow-auto">
            <div id="orgchart"></div>
        </div>
        @endif
    </div>

    <link rel="stylesheet" href="{{ asset('vendor/orgchart/Treant.css') }}">
    <style>
        #orgchart { min-height: 420px; padding: 24px 12px; }
        #orgchart .node { width: auto; height: auto; }
        .jb-card {
            min-width: 220px; max-width: 280px;
            background: #fff; border: 2px solid #1E4FA8; border-radius: 12px;
            font-family: inherit; text-align: center; overflow: hidden;
        }
        .jb-title { background: #1E4FA8; color: #fff; font-weight: 700; font-size: 13px; padding: 8px 10px; }
        .jb-sub { font-size: 11px; color: #555; padding: 4px 10px 0; }
        .jb-pej { padding: 6px 10px 10px; display: flex; flex-direction: column; gap: 8px; }
        .jb-person { border-top: 1px dashed #ddd; padding-top: 8px; font-size: 12px; }
        .jb-person:first-child { border-top: none; padding-top: 0; }
        .jb-nama { font-weight: 700; font-size: 13px; color: #111; }
        .jb-jab { color: #1E4FA8; font-size: 11px; }
        .jb-kontak { color: #555; font-size: 11px; word-break: break-all; }
        .jb-kontak a { color: #1E4FA8; text-decoration: none; }
        .jb-empty { color: #999; font-style: italic; font-size: 11px; padding: 6px 10px 10px; }
        .Treant .collapse-switch { background: #1E4FA8; border-radius: 50%; }
        @media print {
            aside, header, nav, .no-print, .action-bar, .bottom-nav { display: none !important; }
            main { margin: 0 !important; padding: 0 !important; max-width: none !important; }
            body { background: #fff !important; }
            #orgchart-wrap { border: none; overflow: visible; }
            #orgchart { padding: 0; }
            .Treant .collapse-switch { display: none !important; }
        }
    </style>

    <script src="{{ asset('vendor/orgchart/raphael.min.js') }}"></script>
    <script src="{{ asset('vendor/orgchart/Treant.js') }}"></script>
    <script>
        (function () {
            var tree = @json($tree ?? []);
            function esc(s) {
                return String(s == null ? '' : s)
                    .replace(/&/g, '&amp;').replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
            }
            function personHtml(p) {
                var h = '<div class="jb-person">';
                h += '<div class="jb-nama">' + esc(p.nama) + '</div>';
                if (p.jabatan) h += '<div class="jb-jab">' + esc(p.jabatan) + '</div>';
                if (p.phone) h += '<div class="jb-kontak">📞 <a href="tel:' + esc(p.phone.replace(/\s+/g, '')) + '">' + esc(p.phone) + '</a></div>';
                if (p.email) h += '<div class="jb-kontak">✉️ <a href="mailto:' + esc(p.email) + '">' + esc(p.email) + '</a></div>';
                return h + '</div>';
            }
            function cardHtml(n) {
                var h = '<div class="jb-card">';
                h += '<div class="jb-title">' + esc(n.nama) + '</div>';
                var sub = esc(n.kode || '');
                if (n.divisi) sub += (sub ? ' • ' : '') + esc(n.divisi);
                if (sub) h += '<div class="jb-sub">' + sub + '</div>';
                if ((n.pejabat || []).length) {
                    h += '<div class="jb-pej">' + n.pejabat.map(personHtml).join('') + '</div>';
                } else {
                    h += '<div class="jb-empty">— belum ada pejabat —</div>';
                }
                return h + '</div>';
            }
            function toNode(n) {
                return {
                    innerHTML: cardHtml(n),
                    children: (n.children || []).map(toNode)
                };
            }
            if (window.Treant && tree.length) {
                new Treant({
                    chart: {
                        container: '#orgchart',
                        connectors: { type: 'step' },
                        node: { collapsable: true }
                    },
                    nodeStructure: tree.length === 1 ? toNode(tree[0]) : {
                        text: { title: 'Struktur Organisasi' },
                        children: tree.map(toNode)
                    }
                });
            }
        })();
    </script>
</x-layouts::app>
