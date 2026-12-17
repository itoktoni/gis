@props(['items', 'mobile' => false])

@php
    $menu = config('menu.sidebar');
    $role = auth()->user()->role ?? 'guest';
    $restrict = config('permision', []);

    // Prefix modul dari nama route: "voucher.getTable" -> "voucher".
    $prefixOf = fn ($routeName) => str_contains($routeName, '.') ? str($routeName)->before('.')->toString() : $routeName;

    $isBlocked = function ($routeName) use ($role, $restrict, $prefixOf) {
        // admin/developer/editor tidak ada di matrix -> lihat semua.
        if (! isset($restrict[$role])) {
            return false;
        }

        // Menu ditautkan ke halaman tabel: sembunyikan hanya jika aksi 'table' di-deny.
        // (Deny parsial seperti create/update saja tidak menyembunyikan menu.)
        return in_array('table', $restrict[$role][$prefixOf($routeName)] ?? [], true);
    };
@endphp

@foreach($menu as $section)
    @php
        $visible = collect($section['items'] ?? [])->reject(function ($item) use ($isBlocked) {
            if (! empty($item['external'])) {
                return false; // halaman web app mandiri, bukan modul CRUD → lolos permission
            }

            return $isBlocked($item['route'] ?? '');
        });
    @endphp
    @if($visible->isEmpty())
        @continue
    @endif
    @if($section['label'])
        <div class="px-4 pt-4 pb-1 font-label-caps text-label-caps text-on-surface-variant uppercase tracking-widest">{{ $section['label'] }}</div>
    @endif
    @foreach($visible as $item)
        @php
            $external = ! empty($item['external']);
            $routeName = $item['route'] ?? null;
            $url = $external ? ($item['url'] ?? route($routeName)) : route($routeName);
            $matchRoutes = $item['match'] ?? [];
            $isActive = ! $external && (request()->routeIs($routeName)
                || request()->routeIs($routeName . '.*')
                || collect($matchRoutes)->contains(fn ($m) => request()->routeIs($m)));
        @endphp
        <a
            href="{{ $url }}"
            @if($external) target="_blank" rel="noopener" @else wire:navigate @endif
            @if($mobile) @click="drawerOpen = false" @endif
            class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all {{ $mobile ? '' : 'group' }} {{ $isActive ? 'bg-primary text-on-primary font-semibold' : 'bg-surface-container text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' }}"
        >
            <span class="material-symbols-outlined {{ $isActive ? 'text-on-primary' : 'text-on-surface-variant' . ($mobile ? '' : ' group-hover:text-on-surface') }}">{{ $item['icon'] }}</span>
            <span class="font-body-sm">{{ $item['label'] }}</span>
        </a>
    @endforeach
@endforeach
