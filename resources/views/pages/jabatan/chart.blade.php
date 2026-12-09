<?php /** @var array $tree */ ?>

<x-layouts::app>
    <x-breadcrumb :items="[['url' => '/dashboard', 'label' => 'Home'], ['url' => '', 'label' => 'Struktur Organisasi']]" />

    <div class="content mt-4 lg:mt-0">
        <div class="flex flex-wrap items-center gap-2 mb-4 no-print">
            <a href="{{ moduleRoute('getTable') }}" class="inline-flex h-10 items-center justify-center gap-1 rounded-lg border border-outline-variant px-4 text-sm font-semibold text-on-surface-variant hover:bg-surface-container">
                <span class="material-symbols-outlined text-xl">badge</span> Kelola Jabatan
            </a>
            <button type="button" onclick="orgExpandAll(true)" class="inline-flex h-10 items-center justify-center gap-1 rounded-lg border border-outline-variant px-4 text-sm font-semibold text-on-surface-variant hover:bg-surface-container">
                <span class="material-symbols-outlined text-xl">unfold_more</span> Buka Semua
            </button>
            <button type="button" onclick="orgExpandAll(false)" class="inline-flex h-10 items-center justify-center gap-1 rounded-lg border border-outline-variant px-4 text-sm font-semibold text-on-surface-variant hover:bg-surface-container">
                <span class="material-symbols-outlined text-xl">unfold_less</span> Tutup Semua
            </button>
            <button type="button" onclick="window.print()" class="inline-flex h-10 items-center justify-center gap-1 rounded-lg bg-primary px-4 text-sm font-semibold text-white hover:brightness-110">
                <span class="material-symbols-outlined text-xl">print</span> Print Struktur
            </button>
            <span class="text-xs text-on-surface-variant ml-1">Klik kartu jabatan untuk melipat / membuka bawahan.</span>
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

    <style>
        #orgchart { padding: 28px 20px; min-height: 420px; width: max-content; min-width: 100%; margin: 0 auto; }
        #orgchart-wrap { max-width: 100%; }
        .org-tree, .org-tree ul { list-style: none; margin: 0; padding: 0; }
        .org-tree { display: flex; justify-content: center; }
        .org-tree ul { display: flex; justify-content: center; padding-top: 28px; position: relative; }
        .org-tree > li { display: flex; justify-content: center; }
        .org-tree ul > li { display: flex; flex-direction: column; align-items: center; padding: 0 10px; position: relative; flex: none; }
        /* konektor vertikal dari induk */
        .org-tree ul::before { content: ''; position: absolute; top: 0; left: 50%; width: 2px; height: 28px; background: #1E4FA8; transform: translateX(-50%); }
        /* garis horizontal antar saudara */
        .org-tree ul > li::before { content: ''; position: absolute; top: 14px; height: 2px; background: #1E4FA8; left: 0; right: 0; }
        .org-tree ul > li:first-child::before { left: 50%; right: 0; }
        .org-tree ul > li:last-child::before { left: 0; right: 50%; }
        .org-tree ul > li:only-child::before { display: none; }
        /* konektor turun ke kartu */
        .org-tree ul > li::after { content: ''; position: absolute; top: 14px; left: 50%; width: 2px; height: 14px; background: #1E4FA8; transform: translateX(-50%); }
        .org-tree ul > li:only-child::after { display: none; }
        .org-la { display: flex; flex-direction: column; align-items: center; }
        .jb-card {
            min-width: 200px; max-width: 260px;
            background: #fff; border: 2px solid #1E4FA8; border-radius: 12px;
            text-align: center; overflow: hidden; cursor: pointer; position: relative; z-index: 1;
            box-shadow: 0 2px 8px rgba(30,79,168,.12);
        }
        .jb-card.root { border-width: 3px; box-shadow: 0 4px 16px rgba(30,79,168,.25); }
        .jb-title { background: #1E4FA8; color: #fff; font-weight: 700; font-size: 13px; padding: 8px 10px; }
        .jb-card.root .jb-title { font-size: 15px; padding: 10px 12px; }
        .jb-sub { font-size: 11px; color: #555; padding: 4px 10px 0; }
        .jb-pej { padding: 6px 10px 10px; display: flex; flex-direction: column; gap: 6px; }
        .jb-person { border-top: 1px dashed #ddd; padding-top: 6px; font-size: 12px; }
        .jb-person:first-child { border-top: none; padding-top: 0; }
        .jb-nama { font-weight: 700; font-size: 13px; color: #111; }
        .jb-jab { color: #1E4FA8; font-size: 11px; }
        .jb-kontak { color: #555; font-size: 11px; word-break: break-all; }
        .jb-kontak a { color: #1E4FA8; text-decoration: none; }
        .jb-empty { color: #999; font-style: italic; font-size: 11px; padding: 6px 10px 10px; }
        .jb-kids { font-size: 11px; font-weight: 700; color: #1E4FA8; background: #e8effc; border-top: 1px solid #c9d8f5; padding: 4px; }
        .jb-toggle { display: inline-block; margin-left: 6px; font-size: 11px; color: #fff; background: rgba(255,255,255,.25); border-radius: 999px; padding: 0 8px; }
        .org-collapsed > ul { display: none; }
        @media print {
            aside, header, nav, .no-print, .action-bar, .bottom-nav { display: none !important; }
            main { margin: 0 !important; padding: 0 !important; max-width: none !important; }
            body { background: #fff !important; }
            #orgchart-wrap { border: none; overflow: visible; }
            #orgchart { padding: 0; }
            .jb-card { box-shadow: none; break-inside: avoid; }
        }
    </style>

    <script>
        (function () {
            var tree = @json($tree ?? []);
            var wrap = document.getElementById('orgchart');
            if (!wrap || !tree.length) return;
            function esc(s) {
                return String(s == null ? '' : s)
                    .replace(/&/g, '&amp;').replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
            }
            function personHtml(p) {
                var h = '<div class="jb-person">';
                h += '<div class="jb-nama">' + esc(p.nama) + '</div>';
                if (p.jabatan) h += '<div class="jb-jab">' + esc(p.jabatan) + '</div>';
                if (p.phone) h += '<div class="jb-kontak">📞 <a href="tel:' + esc(String(p.phone).replace(/\s+/g, '')) + '">' + esc(p.phone) + '</a></div>';
                if (p.email) h += '<div class="jb-kontak">✉️ <a href="mailto:' + esc(p.email) + '">' + esc(p.email) + '</a></div>';
                return h + '</div>';
            }
            function cardHtml(n, depth, kids) {
                var h = '<div class="jb-card' + (depth === 0 ? ' root' : '') + '">';
                h += '<div class="jb-title">' + esc(n.nama);
                if (kids) h += '<span class="jb-toggle">' + kids + ' bawahan ▾</span>';
                h += '</div>';
                var sub = esc(n.kode || '');
                if (n.divisi) sub += (sub ? ' • ' : '') + esc(n.divisi);
                if (sub) h += '<div class="jb-sub">' + sub + '</div>';
                if ((n.pejabat || []).length) {
                    h += '<div class="jb-pej">' + n.pejabat.map(personHtml).join('') + '</div>';
                } else {
                    h += '<div class="jb-empty">— belum ada pejabat —</div>';
                }
                if (kids) h += '<div class="jb-kids">Klik untuk membuka bawahan</div>';
                return h + '</div>';
            }
            function countKids(n) {
                return (n.children || []).reduce(function (a, c) { return a + 1 + countKids(c); }, 0);
            }
            function buildLi(n, depth) {
                var li = document.createElement('li');
                li.className = 'org-la';
                var kids = countKids(n);
                var card = document.createElement('div');
                card.innerHTML = cardHtml(n, depth, kids);
                var cardEl = card.firstChild;
                li.appendChild(cardEl);
                if ((n.children || []).length) {
                    var ul = document.createElement('ul');
                    n.children.forEach(function (c) { ul.appendChild(buildLi(c, depth + 1)); });
                    li.appendChild(ul);
                    // Mulai terlipat semua: klik kartu membuka 1 tingkat di bawahnya.
                    li.classList.add('org-collapsed');
                    cardEl.addEventListener('click', function (e) {
                        if (e.target.closest('a')) return;
                        li.classList.toggle('org-collapsed');
                        var k = cardEl.querySelector('.jb-kids');
                        if (k) k.textContent = 'Klik untuk ' + (li.classList.contains('org-collapsed') ? 'membuka' : 'melipat') + ' bawahan';
                    });
                }
                return li;
            }
            var root = document.createElement('ul');
            root.className = 'org-tree';
            tree.forEach(function (n) { root.appendChild(buildLi(n, 0)); });
            wrap.appendChild(root);
            window.orgExpandAll = function (open) {
                wrap.querySelectorAll('.org-la').forEach(function (li) {
                    if (!li.querySelector(':scope > ul')) return;
                    li.classList.toggle('org-collapsed', !open);
                    var k = li.querySelector(':scope > div .jb-kids');
                    if (k) k.textContent = 'Klik untuk ' + (open ? 'melipat' : 'membuka') + ' bawahan';
                });
            };
        })();
    </script>
</x-layouts::app>
