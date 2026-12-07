@php
    // Daftar menu kiri. 'active' memakai nama route (wildcard *).
    $menu = [
        'Utama' => [
            ['label' => 'Dashboard', 'icon' => 'solar:widget-2-linear', 'route' => 'dashboard', 'active' => 'dashboard'],
        ],
        'Inventaris' => [
            ['label' => 'Data Barang', 'icon' => 'solar:laptop-minimalistic-linear', 'route' => 'products.index', 'active' => 'products.*'],
            ['label' => 'Stok Barang', 'icon' => 'solar:box-linear', 'route' => 'stock.index', 'active' => 'stock.*'],
        ],
        'Penjualan' => [
            ['label' => 'Transaksi Baru', 'icon' => 'solar:cart-plus-linear', 'route' => 'sales.create', 'active' => 'sales.create'],
            ['label' => 'Riwayat Transaksi', 'icon' => 'solar:bill-list-linear', 'route' => 'sales.index', 'active' => ['sales.index', 'sales.show', 'payments.*']],
            ['label' => 'Laporan Penjualan', 'icon' => 'solar:chart-2-linear', 'route' => 'reports.index', 'active' => 'reports.*'],
        ],
        // Pintasan ke transaksi yang masih perlu ditagih (Belum Lunas + DP).
        'Transaksi Cepat' => [
            ['label' => 'Perlu Ditagih', 'icon' => 'solar:hourglass-linear', 'route' => 'sales.index',
                'params' => ['status' => 'tagihan'], 'badge' => $openSales['total'] ?? null, 'badgeClass' => 'bg-lightwarning text-warning'],
        ],
        'Akun' => [
            ['label' => 'Ubah Password', 'icon' => 'solar:lock-password-linear', 'route' => 'profile.edit', 'active' => 'profile.*'],
        ],
    ];
@endphp

<div id="sidebar-overlay" class="fixed inset-0 z-20 bg-black/50 hidden xl:hidden"></div>
<aside id="sidebar" aria-label="Menu utama"
    class="sidebar fixed left-0 top-0 z-30 h-screen w-[270px] -translate-x-full xl:translate-x-0 transition-transform duration-200 border-e border-border bg-sidebar">

    <div class="px-6 h-[70px] flex items-center justify-between">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2">
            <img src="{{ asset('images/logo-icon.svg') }}" alt="" width="28" height="28">
            <span class="text-lg font-bold text-foreground leading-tight">Laptop<span class="text-primary">Bekas</span></span>
        </a>
        <button type="button" data-sidebar-close aria-label="Tutup menu" class="xl:hidden text-muted-foreground hover:text-primary">
            <x-icon name="tabler:x" />
        </button>
    </div>

    <nav class="h-[calc(100vh-70px)] overflow-y-auto px-6 pb-6 sidebar-scroll">
        @foreach ($menu as $heading => $items)
            <h5 class="mt-6 mb-1 px-3 leading-21 text-sidebar-foreground font-bold uppercase text-xs">{{ $heading }}</h5>
            @foreach ($items as $item)
                @php $isActive = isset($item['active']) && request()->routeIs($item['active']); @endphp
                <a href="{{ route($item['route'], $item['params'] ?? []) }}" data-search="{{ $item['label'] }}"
                   @class(['sidebar-link mt-0.5', 'active' => $isActive])
                   @if ($isActive) aria-current="page" @endif>
                    <x-icon :name="$item['icon']" />
                    <span class="truncate flex-1">{{ $item['label'] }}</span>
                    @if (($item['badge'] ?? null) !== null)
                        <span class="ms-auto min-w-6 rounded-full px-2 py-0.5 text-center text-xs font-semibold tabular-nums {{ $item['badgeClass'] }}">{{ $item['badge'] }}</span>
                    @endif
                </a>
            @endforeach
        @endforeach

    </nav>
</aside>
