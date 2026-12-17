@php
    $role = auth()->user()->role ?? 'guest';
    $navByRole = config('menu.bottom_nav', []);
    $bottomNav = $navByRole[$role] ?? $navByRole['default'] ?? [];

    // Pengaman: saring item yang di-deny untuk role ini.
    $restrict = config('permision', []);
    $prefixOf = fn ($routeName) => str_contains($routeName, '.') ? str($routeName)->before('.')->toString() : $routeName;
    $bottomNav = collect($bottomNav)->reject(function ($item) use ($role, $restrict, $prefixOf) {
        if (! empty($item['external'])) {
            return false; // web app check-in, bukan modul CRUD dengan policy
        }
        if (! isset($restrict[$role])) {
            return false;
        }

        return in_array('table', $restrict[$role][$prefixOf($item['route'] ?? '')] ?? [], true);
    })->values();

    $centerIndex = intdiv($bottomNav->count(), 2);
@endphp

@if($bottomNav->isNotEmpty())
<nav class="md:hidden fixed inset-x-0 bottom-0 z-50 h-16 bg-surface-container-lowest border-t border-outline-variant shadow-[0_-4px_10px_rgba(0,0,0,0.05)]">
    <div class="flex items-center justify-around h-16 px-2">
        @foreach($bottomNav as $index => $item)
            @php
                $external = ! empty($item['external']);
                $routeName = $item['route'] ?? null;
                $url = $external ? ($item['url'] ?? route($routeName)) : route($routeName);
                $isActive = ! $external && (request()->routeIs($routeName) || request()->routeIs($routeName . '.*'));
                $isCenter = $index === $centerIndex;
            @endphp

            @if($isCenter)
                <div class="flex items-center justify-center flex-1 -mt-4">
                    <a
                        href="{{ $url }}"
                        @if($external) target="_blank" rel="noopener" @else wire:navigate @endif
                        class="flex items-center justify-center bg-primary text-on-primary w-14 h-14 rounded-2xl shadow-lg ring-4 ring-surface-container-lowest active:scale-90 transition-all"
                    >
                        <span class="material-symbols-outlined text-[28px]">{{ $item['icon'] }}</span>
                    </a>
                </div>
            @else
                <a href="{{ $url }}" @if($external) target="_blank" rel="noopener" @else wire:navigate @endif class="flex flex-col items-center justify-center transition-all flex-1 {{ $isActive ? 'text-primary opacity-100' : 'text-on-surface-variant opacity-60 hover:opacity-100' }}">
                    <span class="material-symbols-outlined text-[24px]">{{ $item['icon'] }}</span>
                    <span class="text-[10px] font-bold uppercase tracking-tighter">{{ $item['label'] }}</span>
                </a>
            @endif
        @endforeach
    </div>
</nav>
@endif
