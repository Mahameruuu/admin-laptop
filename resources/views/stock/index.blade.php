<x-layouts.app title="Stok Barang" icon="solar:box-linear">
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6 mb-6">
        <x-stat label="Total unit tersedia" :value="number_format($counts['units'], 0, ',', '.').' unit'" icon="solar:box-linear" color="primary" />
        <x-stat label="Produk tersedia" :value="$counts['available'].' produk'" icon="solar:check-circle-linear" color="success" />
        <x-stat :label="'Stok rendah (≤ '.$threshold.')'" :value="$counts['low'].' produk'" icon="solar:danger-triangle-linear" color="warning" />
        <x-stat label="Stok habis" :value="$counts['out'].' produk'" icon="solar:close-circle-linear" color="error" />
    </div>

    <div class="card-box">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="card-title">Stok Setiap Laptop</h2>
                <p class="text-sm text-muted-foreground">Stok berkurang otomatis saat transaksi dibuat dan kembali saat transaksi dibatalkan. Untuk koreksi stok, gunakan tombol Ubah Stok.</p>
            </div>
        </div>

        <form method="GET" action="{{ route('stock.index') }}" class="flex flex-wrap gap-3" role="search">
            <input name="q" type="search" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="Cari nama atau kode..." class="form-input max-w-xs" aria-label="Cari">
            <div class="tabs" role="group" aria-label="Filter stok">
                @foreach (['' => 'Semua', 'tersedia' => 'Tersedia', 'rendah' => 'Stok rendah', 'habis' => 'Habis'] as $key => $label)
                    <a href="{{ route('stock.index', array_filter(['q' => $filters['q'] ?? null, 'state' => $key ?: null])) }}"
                       class="tab" aria-selected="{{ ($filters['state'] ?? '') === $key ? 'true' : 'false' }}">{{ $label }}</a>
                @endforeach
            </div>
            <button type="submit" class="btn-primary">Cari</button>
        </form>

        @if ($products->isEmpty())
            <x-empty title="Tidak ada data stok" message="Tidak ada barang aktif yang sesuai filter." />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Kode</th><th>Nama Laptop</th><th>Brand</th><th class="num">Harga Jual</th><th class="num">Stok</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
                    <tbody>
                        @foreach ($products as $product)
                            <tr>
                                <td>{{ $product->product_code }}</td>
                                <td><a href="{{ route('products.show', $product) }}" class="font-semibold hover:text-primary">{{ $product->name }}</a></td>
                                <td>{{ $product->brand }}</td>
                                <td class="num">@rupiah($product->selling_price)</td>
                                <td class="num font-semibold">{{ $product->stock }}</td>
                                <td>
                                    @php($s = $product->stockState())
                                    <span @class(['badge-success' => $s === 'tersedia', 'badge-warning' => $s === 'rendah', 'badge-error' => $s === 'habis'])>{{ ucfirst($s) }}</span>
                                </td>
                                <td class="text-right">
                                    <a href="{{ route('products.edit', $product) }}#stock" class="btn-light btn-sm">Ubah Stok</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $products->links() }}
        @endif
    </div>
</x-layouts.app>
