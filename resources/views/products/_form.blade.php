{{-- Form barang dipakai halaman tambah & edit --}}
@php
    $field = fn (string $name) => ['form-input', 'is-invalid' => $errors->has($name)];
    $rp = fn ($v) => $v === null || $v === '' ? '' : number_format((int) preg_replace('/\D/', '', (string) $v), 0, ',', '.');
@endphp

<div class="grid grid-cols-1 md:grid-cols-2 gap-5">
    <div>
        {{-- Tanpa atribut name: kode tidak dikirim, dibuat otomatis oleh server. --}}
        <label for="product_code" class="form-label">Kode Barang</label>
        <input id="product_code" value="{{ $product->product_code }}" readonly tabindex="-1"
            class="form-input" aria-describedby="product_code_hint">
        <p id="product_code_hint" class="form-hint">
            {{ $product->exists ? 'Kode barang tidak bisa diubah.' : 'Dibuat otomatis berurutan saat disimpan.' }}
        </p>
    </div>
    <div>
        <label for="name" class="form-label">Nama / Model Laptop <span class="text-error">*</span></label>
        <input id="name" name="name" required maxlength="150" value="{{ old('name', $product->name) }}" @class($field('name')) placeholder="Lenovo ThinkPad T480">
        @error('name')<p class="form-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="brand" class="form-label">Brand <span class="text-error">*</span></label>
        <input id="brand" name="brand" required maxlength="50" list="brand-list" value="{{ old('brand', $product->brand) }}" @class($field('brand')) placeholder="Lenovo">
        <datalist id="brand-list">
            @foreach (['Lenovo', 'Dell', 'HP', 'ASUS', 'Acer', 'Apple', 'Toshiba', 'MSI', 'Samsung', 'Microsoft'] as $b)<option value="{{ $b }}">@endforeach
        </datalist>
        @error('brand')<p class="form-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="processor" class="form-label">Processor <span class="text-error">*</span></label>
        <input id="processor" name="processor" required maxlength="100" list="processor-list" autocomplete="off"
            value="{{ old('processor', $product->processor) }}" @class($field('processor')) placeholder="Pilih atau ketik, mis. Intel Core i5-8350U">
        <datalist id="processor-list">
            @foreach (\App\Models\Product::processorSuggestions() as $cpu)<option value="{{ $cpu }}">@endforeach
        </datalist>
        @error('processor')<p class="form-error">{{ $message }}</p>@else<p class="form-hint">Pilih dari daftar, atau ketik model lain jika tidak ada.</p>@enderror
    </div>
    <div>
        <label for="ram" class="form-label">RAM <span class="text-error">*</span></label>
        <select id="ram" name="ram" required @class($field('ram'))>
            <option value="">Pilih RAM</option>
            @foreach (\App\Models\Product::optionsFor('ram', $product) as $r)
                <option value="{{ $r }}" @selected(old('ram', $product->ram) === $r)>{{ $r }}</option>
            @endforeach
        </select>
        @error('ram')<p class="form-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="storage" class="form-label">Storage <span class="text-error">*</span></label>
        <select id="storage" name="storage" required @class($field('storage'))>
            <option value="">Pilih storage</option>
            @foreach (\App\Models\Product::optionsFor('storage', $product) as $s)
                <option value="{{ $s }}" @selected(old('storage', $product->storage) === $s)>{{ $s }}</option>
            @endforeach
        </select>
        @error('storage')<p class="form-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="condition" class="form-label">Kondisi <span class="text-error">*</span></label>
        <select id="condition" name="condition" required @class($field('condition'))>
            <option value="">Pilih kondisi</option>
            @foreach ($conditions as $c)
                <option value="{{ $c }}" @selected(old('condition', $product->condition) === $c)>{{ $c }}</option>
            @endforeach
        </select>
        @error('condition')<p class="form-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="stock" class="form-label">Stok <span class="text-error">*</span></label>
        <input id="stock" name="stock" type="number" min="0" max="100000" step="1" required value="{{ old('stock', $product->stock) }}" @class($field('stock'))>
        @error('stock')<p class="form-error">{{ $message }}</p>@else<p class="form-hint">Jumlah unit yang tersedia. Berkurang otomatis saat terjual.</p>@enderror
    </div>
    <div>
        <label for="purchase_price" class="form-label">Harga Beli (Rp) <span class="text-error">*</span></label>
        <input id="purchase_price" name="purchase_price" inputmode="numeric" required data-rupiah value="{{ $rp(old('purchase_price', $product->purchase_price)) }}" @class($field('purchase_price')) placeholder="2.500.000">
        @error('purchase_price')<p class="form-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="selling_price" class="form-label">Harga Jual (Rp) <span class="text-error">*</span></label>
        <input id="selling_price" name="selling_price" inputmode="numeric" required data-rupiah value="{{ $rp(old('selling_price', $product->selling_price)) }}" @class($field('selling_price')) placeholder="3.000.000">
        @error('selling_price')<p class="form-error">{{ $message }}</p>@enderror
    </div>
    <div class="md:col-span-2">
        <label for="description" class="form-label">Deskripsi</label>
        <textarea id="description" name="description" rows="3" maxlength="2000" @class($field('description')) placeholder="Kelengkapan, kondisi fisik, garansi...">{{ old('description', $product->description) }}</textarea>
        @error('description')<p class="form-error">{{ $message }}</p>@enderror
    </div>
    <div class="md:col-span-2">
        <input type="hidden" name="is_active" value="0">
        <label class="inline-flex items-center gap-2 text-sm cursor-pointer">
            <input type="checkbox" name="is_active" value="1" class="size-4 accent-primary" @checked(old('is_active', $product->is_active ?? true))>
            Barang aktif (tampil dan bisa dijual)
        </label>
    </div>
</div>
