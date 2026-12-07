<x-layouts.app title="Dashboard" icon="solar:widget-2-linear">
    <div class="grid grid-cols-12 gap-6">

        {{-- Sapaan (gaya ProfileWelcome.tsx) --}}
        <div class="col-span-12">
            <div class="relative flex items-center justify-between bg-lightsecondary rounded-lg p-6 overflow-hidden">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/user-1.jpg') }}" alt="" width="48" height="48" class="size-12 rounded-full object-cover">
                    <div>
                        <h2 class="text-lg">Selamat datang, {{ auth()->user()->name }}</h2>
                        <p class="text-sm text-bodytext dark:text-muted-foreground">
                            {{ now()->translatedFormat('l, d F Y') }} &bull; Ringkasan penjualan {{ config('store.name') }}
                        </p>
                    </div>
                </div>
                <img src="{{ asset('images/welcome-bg2.png') }}" alt="" class="hidden lg:block absolute right-6 -bottom-6 h-32">
            </div>
        </div>

        {{-- A. Summary cards --}}
        <div class="col-span-12 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6">
            <x-stat label="Total Produk" :value="number_format($summary['total_products'], 0, ',', '.')" icon="solar:laptop-minimalistic-linear" color="primary" hint="Lihat data barang" :href="route('products.index')" />
            <x-stat label="Total Stok" :value="number_format($summary['total_stock'], 0, ',', '.').' unit'" icon="solar:box-linear" color="secondary" hint="Lihat stok" :href="route('stock.index')" />
            <x-stat label="Total Transaksi" :value="number_format($summary['total_transactions'], 0, ',', '.')" icon="solar:bill-list-linear" color="warning" hint="Transaksi valid (tidak dibatalkan)" />
            <x-stat label="Total Pendapatan" :value="\App\Support\Rupiah::format($summary['total_revenue'])" icon="solar:wallet-money-linear" color="success" hint="Pembayaran terkonfirmasi" />
        </div>

        {{-- B. Grafik penjualan (data dari API, ada state loading/kosong/error) --}}
        <div class="col-span-12 lg:col-span-8">
            <div class="card-box h-full" id="sales-chart-box" data-url="{{ route('api.dashboard.sales-chart') }}" data-tabs>
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="card-title">Grafik Penjualan</h2>
                        <p class="text-sm text-muted-foreground">Total penjualan periode ini: <span class="font-semibold text-foreground" data-chart-total>-</span></p>
                    </div>
                    <div class="tabs" role="tablist" aria-label="Periode grafik">
                        <button type="button" class="tab" role="tab" data-tab="daily">Harian (30 hari)</button>
                        <button type="button" class="tab" role="tab" data-tab="monthly">Bulanan (12 bulan)</button>
                    </div>
                </div>
                <div class="relative min-h-[320px]">
                    <p data-state class="absolute inset-0 flex items-center justify-center text-sm text-muted-foreground" aria-live="polite">Memuat data grafik...</p>
                    <div data-chart class="invisible"></div>
                </div>
            </div>
        </div>

        {{-- D. Informasi stok --}}
        <div class="col-span-12 lg:col-span-4">
            <div class="card-box h-full">
                <div class="flex items-center justify-between">
                    <h2 class="card-title">Peringatan Stok</h2>
                    <a href="{{ route('stock.index') }}" class="text-sm text-primary hover:underline">Semua stok</a>
                </div>

                <div>
                    <p class="text-sm font-semibold text-error mb-2 flex items-center gap-2">
                        <x-icon name="solar:close-circle-linear" class="size-4" /> Stok habis ({{ $alerts['out']->count() }})
                    </p>
                    @forelse ($alerts['out'] as $p)
                        <a href="{{ route('products.show', $p) }}" class="flex justify-between py-1.5 text-sm hover:text-primary">
                            <span class="truncate">{{ $p->name }}</span><span class="badge-error">0</span>
                        </a>
                    @empty
                        <p class="text-sm text-muted-foreground">Tidak ada produk yang habis.</p>
                    @endforelse
                </div>

                <div>
                    <p class="text-sm font-semibold text-warning mb-2 flex items-center gap-2">
                        <x-icon name="solar:danger-triangle-linear" class="size-4" /> Stok rendah (&le; {{ config('store.low_stock_threshold') }}) ({{ $alerts['low']->count() }})
                    </p>
                    @forelse ($alerts['low'] as $p)
                        <a href="{{ route('products.show', $p) }}" class="flex justify-between py-1.5 text-sm hover:text-primary">
                            <span class="truncate">{{ $p->name }}</span><span class="badge-warning">{{ $p->stock }}</span>
                        </a>
                    @empty
                        <p class="text-sm text-muted-foreground">Tidak ada produk dengan stok rendah.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- C. Transaksi terbaru --}}
        <div class="col-span-12 lg:col-span-8">
            <div class="card-box">
                <div class="flex items-center justify-between">
                    <h2 class="card-title">Transaksi Terbaru</h2>
                    <a href="{{ route('sales.index') }}" class="text-sm text-primary hover:underline">Lihat semua</a>
                </div>
                @if ($recentSales->isEmpty())
                    <x-empty title="Belum ada transaksi" message="Transaksi yang dibuat akan tampil di sini.">
                        <a href="{{ route('sales.create') }}" class="btn-primary">Buat Transaksi</a>
                    </x-empty>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>No. Transaksi</th><th>Tanggal</th><th>Pelanggan</th><th class="num">Total</th><th>Status</th></tr></thead>
                            <tbody>
                                @foreach ($recentSales as $sale)
                                    <tr>
                                        <td><a href="{{ route('sales.show', $sale) }}" class="text-primary font-medium hover:underline">{{ $sale->invoice_number }}</a></td>
                                        <td>{{ $sale->transaction_date->format('d/m/Y H:i') }}</td>
                                        <td>{{ $sale->customerName() }}</td>
                                        <td class="num">@rupiah($sale->total_amount)</td>
                                        <td>
                                            @if ($sale->isCancelled())
                                                <span class="{{ $sale->transaction_status->badge() }}">{{ $sale->transaction_status->label() }}</span>
                                            @else
                                                <span class="{{ $sale->payment_status->badge() }}">{{ $sale->payment_status->label() }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        {{-- D. Jumlah stok setiap produk --}}
        <div class="col-span-12 lg:col-span-4">
            <div class="card-box">
                <h2 class="card-title">Stok per Produk</h2>
                @if ($stockList->isEmpty())
                    <x-empty title="Belum ada barang" />
                @else
                    <ul class="divide-y divide-border">
                        @foreach ($stockList as $p)
                            <li class="flex items-center justify-between gap-3 py-2.5">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium truncate">{{ $p->name }}</p>
                                    <p class="text-xs text-muted-foreground">{{ $p->product_code }}</p>
                                </div>
                                @include('partials.stock-badge', ['product' => $p])
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</x-layouts.app>
