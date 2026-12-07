<x-layouts.app title="Data Barang" icon="solar:laptop-minimalistic-linear">
    <div class="card-box">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="card-title">Daftar Laptop</h2>
                <p class="text-sm text-muted-foreground">Kelola data laptop bekas beserta harga dan stoknya.</p>
            </div>
            <a href="{{ route('products.create') }}" class="btn-primary">
                <x-icon name="tabler:plus" class="size-4" /> Tambah Barang
            </a>
        </div>

        {{-- Pencarian & filter (GET, nilai divalidasi di server) --}}
        <form method="GET" action="{{ route('products.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3" role="search">
            <div class="md:col-span-4">
                <label for="q" class="sr-only">Cari</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" maxlength="100"
                    placeholder="Cari nama atau kode barang..." class="form-input">
            </div>
            <div class="md:col-span-2">
                <label for="brand" class="sr-only">Brand</label>
                <select id="brand" name="brand" class="form-input">
                    <option value="">Semua brand</option>
                    @foreach ($brands as $b)
                        <option value="{{ $b }}" @selected(($filters['brand'] ?? '') === $b)>{{ $b }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <label for="condition" class="sr-only">Kondisi</label>
                <select id="condition" name="condition" class="form-input">
                    <option value="">Semua kondisi</option>
                    @foreach ($conditions as $c)
                        <option value="{{ $c }}" @selected(($filters['condition'] ?? '') === $c)>{{ $c }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <label for="status" class="sr-only">Status</label>
                <select id="status" name="status" class="form-input">
                    <option value="aktif" @selected($filters['status'] === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($filters['status'] === 'nonaktif')>Nonaktif</option>
                    <option value="semua" @selected($filters['status'] === 'semua')>Semua</option>
                </select>
            </div>
            <div class="md:col-span-2 flex gap-2">
                <button type="submit" class="btn-primary flex-1">Cari</button>
                <a href="{{ route('products.index') }}" class="btn-ghost" title="Reset filter">Reset</a>
            </div>
        </form>

        @if ($products->isEmpty())
            <x-empty title="Barang tidak ditemukan" message="Coba ubah kata kunci/filter, atau tambahkan barang baru.">
                <a href="{{ route('products.create') }}" class="btn-primary">Tambah Barang</a>
            </x-empty>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kode</th><th>Nama Laptop</th><th>Spesifikasi</th><th>Kondisi</th>
                            <th class="num">Harga Jual</th><th>Stok</th><th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $product)
                            <tr @class(['opacity-60' => ! $product->is_active])>
                                <td class="font-medium">{{ $product->product_code }}</td>
                                <td>
                                    <a href="{{ route('products.show', $product) }}" class="font-semibold hover:text-primary">{{ $product->name }}</a>
                                    <p class="text-xs text-muted-foreground">{{ $product->brand }}
                                        @unless ($product->is_active) &bull; <span class="badge-muted">Nonaktif</span> @endunless
                                    </p>
                                </td>
                                <td class="text-xs text-bodytext dark:text-muted-foreground">
                                    {{ $product->processor }}<br>{{ $product->ram }} &bull; {{ $product->storage }}
                                </td>
                                <td><span class="badge-info">{{ $product->condition }}</span></td>
                                <td class="num font-medium">@rupiah($product->selling_price)</td>
                                <td>@include('partials.stock-badge', ['product' => $product])</td>
                                <td class="text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <a href="{{ route('products.show', $product) }}" class="btn-icon" title="Detail" aria-label="Detail {{ $product->name }}"><x-icon name="solar:eye-linear" class="size-4" /></a>
                                        <a href="{{ route('products.edit', $product) }}" class="btn-icon" title="Edit" aria-label="Edit {{ $product->name }}"><x-icon name="solar:pen-linear" class="size-4" /></a>
                                        @if ($product->is_active)
                                            <form method="POST" action="{{ route('products.destroy', $product) }}"
                                                data-confirm="Hapus barang {{ $product->name }}? Jika barang sudah pernah terjual, barang hanya dinonaktifkan."
                                                data-confirm-title="Hapus Barang" data-confirm-ok="Ya, hapus" data-confirm-danger>
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn-icon hover:!bg-lighterror hover:!text-error" title="Hapus" aria-label="Hapus {{ $product->name }}"><x-icon name="solar:trash-bin-trash-linear" class="size-4" /></button>
                                            </form>
                                        @endif
                                    </div>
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
