<x-layouts.app title="Transaksi Baru" icon="solar:cart-plus-linear" :breadcrumb="['Riwayat Transaksi' => route('sales.index')]">
    @php
        $oldItems = collect(old('items', []))->filter(fn ($r) => ! empty($r['product_id']))->values();
        $productOptions = function ($selected = null) use ($products) {
            $html = '<option value="">Pilih laptop...</option>';
            foreach ($products as $p) {
                $html .= '<option value="'.$p->id.'" data-price="'.$p->selling_price.'" data-stock="'.$p->stock.'"'
                    .((string) $selected === (string) $p->id ? ' selected' : '').'>'
                    .e($p->product_code.' - '.$p->name.' ('.\App\Support\Rupiah::format($p->selling_price).', stok '.$p->stock.')')
                    .'</option>';
            }
            return $html;
        };
    @endphp

    @if ($products->isEmpty())
        <div class="card-box">
            <x-empty title="Tidak ada barang yang bisa dijual" message="Semua barang stoknya habis atau nonaktif. Tambahkan stok terlebih dahulu.">
                <a href="{{ route('stock.index') }}" class="btn-primary">Lihat Stok</a>
            </x-empty>
        </div>
    @else
    <form method="POST" action="{{ route('sales.store') }}" id="sale-form" data-preselect="{{ $preselect }}" class="grid grid-cols-12 gap-6">
        @csrf

        <div class="col-span-12 xl:col-span-8 flex flex-col gap-6">
            {{-- Data pelanggan --}}
            <div class="card-box">
                <h2 class="card-title">1. Informasi Pelanggan</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label for="customer_name" class="form-label">Nama Pelanggan <span class="text-error">*</span></label>
                        <input id="customer_name" name="customer_name" required maxlength="100" value="{{ old('customer_name') }}" @class(['form-input', 'is-invalid' => $errors->has('customer_name')]) placeholder="Nama pembeli">
                        @error('customer_name')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="customer_phone" class="form-label">No. Telepon <span class="text-muted-foreground font-normal">(opsional)</span></label>
                        <input id="customer_phone" name="customer_phone" type="tel" maxlength="20" value="{{ old('customer_phone') }}" @class(['form-input', 'is-invalid' => $errors->has('customer_phone')]) placeholder="08xxxxxxxxxx">
                        @error('customer_phone')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="transaction_date" class="form-label">Tanggal Transaksi <span class="text-error">*</span></label>
                        <input id="transaction_date" name="transaction_date" type="date" required max="{{ now()->format('Y-m-d') }}" value="{{ old('transaction_date', now()->format('Y-m-d')) }}" @class(['form-input', 'is-invalid' => $errors->has('transaction_date')])>
                        @error('transaction_date')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            {{-- Barang --}}
            <div class="card-box">
                <div class="flex items-center justify-between">
                    <h2 class="card-title">2. Barang yang Dijual</h2>
                    <button type="button" class="btn-light btn-sm" data-add-item><x-icon name="tabler:plus" class="size-4" /> Tambah Barang</button>
                </div>
                @error('items')<div class="alert-error"><x-icon name="solar:danger-triangle-linear" class="size-5" /> {{ $message }}</div>@enderror
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th class="min-w-72">Laptop</th><th class="num">Harga</th><th class="w-28">Jumlah</th><th class="num">Subtotal</th><th></th></tr></thead>
                        <tbody data-items>
                            @foreach ($oldItems as $i => $row)
                                @include('sales._item-row', ['index' => $i, 'options' => $productOptions($row['product_id']), 'qty' => $row['quantity'] ?? 1])
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <template id="item-row-template">
                    @include('sales._item-row', ['index' => '__INDEX__', 'options' => $productOptions(), 'qty' => 1])
                </template>
            </div>
        </div>

        {{-- Ringkasan & pembayaran --}}
        <div class="col-span-12 xl:col-span-4">
            <div class="card-box xl:sticky xl:top-24">
                <h2 class="card-title">3. Ringkasan & Pembayaran</h2>
                <div class="flex items-center justify-between rounded-lg bg-lightprimary p-4">
                    <span class="text-sm font-medium text-primary">Total Transaksi</span>
                    <span class="text-2xl font-bold text-primary" data-total>Rp0</span>
                </div>

                @php
                    $payType = old('payment_type', \App\Enums\PaymentType::Full->value);
                    $methodHints = [
                        'CASH' => 'Uang tunai diterima, pembayaran langsung <b>Confirmed</b>.',
                        'VA' => '<span class="badge-simulasi">SIMULASI</span> Nomor VA dummy dibuat. Status berubah setelah admin mengonfirmasi.',
                        'QRIS' => '<span class="badge-simulasi">SIMULASI</span> QR dummy ditampilkan. Status berubah setelah admin mengonfirmasi.',
                    ];
                @endphp
                <div class="flex flex-col gap-4" data-pay-section>
                    <div>
                        <label for="payment_type" class="form-label">Status Pembayaran <span class="text-error">*</span></label>
                        <select id="payment_type" name="payment_type" required @class(['form-input', 'is-invalid' => $errors->has('payment_type')])>
                            @foreach (\App\Enums\PaymentType::cases() as $t)
                                <option value="{{ $t->value }}" @selected($payType === $t->value)>{{ $t->label() }}</option>
                            @endforeach
                        </select>
                        @error('payment_type')<p class="form-error">{{ $message }}</p>@enderror
                        <p class="form-hint" data-type-hint="LUNAS" hidden>Pelanggan membayar penuh sebesar total transaksi.</p>
                        <p class="form-hint" data-type-hint="DP" hidden>Pelanggan membayar sebagian. Sisanya dilunasi nanti dari halaman detail transaksi.</p>
                        <p class="form-hint" data-type-hint="BELUM_BAYAR" hidden>Transaksi disimpan dengan status <b>Belum Lunas</b>. Pembayaran dicatat nanti dari halaman detail transaksi.</p>
                    </div>

                    <div class="flex flex-col gap-4" data-pay-fields>
                        <div>
                            <label for="payment_method" class="form-label">Metode Pembayaran <span class="text-error">*</span></label>
                            <select id="payment_method" name="payment_method" @class(['form-input', 'is-invalid' => $errors->has('payment_method')])>
                                @foreach ($methods as $m)
                                    <option value="{{ $m->value }}" @selected(old('payment_method', 'CASH') === $m->value)>{{ $m->value === 'CASH' ? 'Cash (Tunai)' : $m->label() }}</option>
                                @endforeach
                            </select>
                            @error('payment_method')<p class="form-error">{{ $message }}</p>@enderror
                            @foreach ($methodHints as $key => $hint)
                                <p class="form-hint" data-method-hint="{{ $key }}" hidden>{!! $hint !!}</p>
                            @endforeach
                        </div>
                        <div>
                            <label for="payment_amount" class="form-label">Nominal Dibayar (Rp) <span class="text-error">*</span></label>
                            <input id="payment_amount" name="payment_amount" inputmode="numeric" data-rupiah value="{{ old('payment_amount') }}" @class(['form-input', 'is-invalid' => $errors->has('payment_amount')])>
                            @error('payment_amount')<p class="form-error">{{ $message }}</p>@else
                                <p class="form-hint" data-amount-hint="LUNAS" hidden>Otomatis sama dengan total transaksi.</p>
                                <p class="form-hint" data-amount-hint="DP" hidden>Harus lebih kecil dari total transaksi.</p>
                            @enderror
                        </div>
                        <div>
                            <label for="payment_notes" class="form-label">Keterangan <span class="text-muted-foreground font-normal">(opsional)</span></label>
                            <input id="payment_notes" name="payment_notes" maxlength="255" value="{{ old('payment_notes') }}" class="form-input">
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn-primary h-11 w-full" data-submit>
                    <x-icon name="solar:check-circle-linear" class="size-5" /> Simpan Transaksi
                </button>
                <p class="text-xs text-muted-foreground text-center">Stok dicek ulang dan dikurangi otomatis saat transaksi disimpan.</p>
            </div>
        </div>
    </form>
    @endif
</x-layouts.app>
