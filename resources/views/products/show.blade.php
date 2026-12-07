<x-layouts.app title="Detail Barang" icon="solar:laptop-minimalistic-linear" :breadcrumb="['Data Barang' => route('products.index')]">
    <div class="grid grid-cols-12 gap-6">
        <div class="col-span-12 lg:col-span-8">
            <div class="card-box">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-sm text-muted-foreground">{{ $product->product_code }} &bull; {{ $product->brand }}</p>
                        <h2 class="text-xl">{{ $product->name }}</h2>
                        <div class="flex flex-wrap gap-2 mt-2">
                            <span class="badge-info">{{ $product->condition }}</span>
                            @include('partials.stock-badge', ['product' => $product])
                            @if ($product->is_active)
                                <span class="badge-success">Aktif</span>
                            @else
                                <span class="badge-muted">Nonaktif</span>
                            @endif
                        </div>
                    </div>
                    <div class="flex gap-2">
                        <a href="{{ route('products.edit', $product) }}" class="btn-light"><x-icon name="solar:pen-linear" class="size-4" /> Edit</a>
                        @if ($product->is_active)
                            <form method="POST" action="{{ route('products.destroy', $product) }}"
                                data-confirm="Hapus barang {{ $product->name }}? Jika barang sudah pernah terjual, barang hanya dinonaktifkan."
                                data-confirm-title="Hapus Barang" data-confirm-ok="Ya, hapus" data-confirm-danger>
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-danger"><x-icon name="solar:trash-bin-trash-linear" class="size-4" /> Hapus</button>
                            </form>
                        @endif
                    </div>
                </div>

                <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-8">
                    <div class="dl-row"><dt>Processor</dt><dd>{{ $product->processor }}</dd></div>
                    <div class="dl-row"><dt>RAM</dt><dd>{{ $product->ram }}</dd></div>
                    <div class="dl-row"><dt>Storage</dt><dd>{{ $product->storage }}</dd></div>
                    <div class="dl-row"><dt>Kondisi</dt><dd>{{ $product->condition }}</dd></div>
                    <div class="dl-row"><dt>Harga Beli</dt><dd>@rupiah($product->purchase_price)</dd></div>
                    <div class="dl-row"><dt>Harga Jual</dt><dd class="text-primary">@rupiah($product->selling_price)</dd></div>
                    <div class="dl-row"><dt>Margin per unit</dt><dd>@rupiah($product->selling_price - $product->purchase_price)</dd></div>
                    <div class="dl-row"><dt>Stok</dt><dd>{{ $product->stock }} unit</dd></div>
                    <div class="dl-row"><dt>Dibuat</dt><dd>{{ $product->created_at->format('d/m/Y H:i') }}</dd></div>
                    <div class="dl-row"><dt>Diperbarui</dt><dd>{{ $product->updated_at->format('d/m/Y H:i') }}</dd></div>
                </dl>

                <div>
                    <p class="form-label">Deskripsi</p>
                    {{-- nl2br(e()) : teks di-escape dulu, aman dari XSS --}}
                    <p class="text-sm text-bodytext dark:text-muted-foreground">{!! nl2br(e($product->description ?: '-')) !!}</p>
                </div>
            </div>
        </div>

        <div class="col-span-12 lg:col-span-4 flex flex-col gap-6">
            <x-stat label="Terjual (transaksi valid)" :value="$sold.' unit'" icon="solar:cart-check-linear" color="success" />
            <x-stat label="Stok tersedia" :value="$product->stock.' unit'" icon="solar:box-linear" color="secondary" />
            @if ($product->is_active && $product->stock > 0)
                <a href="{{ route('sales.create', ['product' => $product->id]) }}" class="btn-primary h-11">
                    <x-icon name="solar:cart-plus-linear" class="size-5" /> Jual Barang Ini
                </a>
            @elseif ($product->stock <= 0)
                <div class="alert-warning"><x-icon name="solar:danger-triangle-linear" class="size-5" /> Stok habis, barang tidak dapat dijual.</div>
            @endif
        </div>
    </div>
</x-layouts.app>
