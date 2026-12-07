<x-layouts.app title="Tambah Barang" icon="solar:laptop-minimalistic-linear" :breadcrumb="['Data Barang' => route('products.index')]">
    <form method="POST" action="{{ route('products.store') }}" class="card-box max-w-4xl">
        @csrf
        <h2 class="card-title">Data Laptop Baru</h2>
        @include('products._form')
        <div class="flex justify-end gap-2">
            <a href="{{ route('products.index') }}" class="btn-ghost">Batal</a>
            <button type="submit" class="btn-primary">Simpan Barang</button>
        </div>
    </form>
</x-layouts.app>
