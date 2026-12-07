<x-layouts.app title="Edit Barang" icon="solar:pen-linear" :breadcrumb="['Data Barang' => route('products.index'), $product->product_code => route('products.show', $product)]">
    <form method="POST" action="{{ route('products.update', $product) }}" class="card-box max-w-4xl">
        @csrf
        @method('PUT')
        <h2 class="card-title">Edit {{ $product->name }}</h2>
        <div class="alert-info">
            <x-icon name="solar:info-circle-linear" class="size-5 mt-0.5" />
            <p>Perubahan harga tidak mengubah transaksi lama, karena harga di setiap transaksi sudah disimpan saat transaksi dibuat.</p>
        </div>
        @include('products._form')
        <div class="flex justify-end gap-2">
            <a href="{{ route('products.show', $product) }}" class="btn-ghost">Batal</a>
            <button type="submit" class="btn-primary">Simpan Perubahan</button>
        </div>
    </form>
</x-layouts.app>
