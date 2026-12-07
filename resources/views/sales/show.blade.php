<x-layouts.app :title="$sale->invoice_number" icon="solar:bill-list-linear" :breadcrumb="['Riwayat Transaksi' => route('sales.index')]">
    <div class="grid grid-cols-12 gap-6">
        <div class="col-span-12 xl:col-span-8 flex flex-col gap-6">

            @if ($sale->isCancelled())
                <div class="alert-error">
                    <x-icon name="solar:close-circle-linear" class="size-5 mt-0.5" />
                    <div>
                        <p class="font-semibold">Transaksi dibatalkan pada {{ $sale->cancelled_at->format('d/m/Y H:i') }}</p>
                        <p>Stok sudah dikembalikan dan transaksi tidak dihitung dalam laporan.@if ($sale->cancel_reason) Alasan: {{ $sale->cancel_reason }}@endif</p>
                    </div>
                </div>
            @endif

            {{-- Informasi transaksi --}}
            <div class="card-box">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-sm text-muted-foreground">Nomor Transaksi</p>
                        <h2 class="text-xl">{{ $sale->invoice_number }}</h2>
                        <div class="flex gap-2 mt-2">
                            <span class="{{ $sale->transaction_status->badge() }}">{{ $sale->transaction_status->label() }}</span>
                            <span class="{{ $sale->payment_status->badge() }}">{{ $sale->payment_status->label() }}</span>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2 no-print">
                        <a href="{{ route('sales.receipt', $sale) }}" class="btn-light">
                            <x-icon name="solar:printer-linear" class="size-4" /> Cetak Nota
                        </a>
                        @if ($canCancel)
                            <button type="button" class="btn-danger" data-modal-open="cancel-modal">
                                <x-icon name="solar:close-circle-linear" class="size-4" /> Batalkan Transaksi
                            </button>
                        @endif
                    </div>
                </div>
                <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-8">
                    <div class="dl-row"><dt>Tanggal</dt><dd>{{ $sale->transaction_date->translatedFormat('d F Y, H:i') }}</dd></div>
                    <div class="dl-row"><dt>Pelanggan</dt><dd>{{ $sale->customerName() }}</dd></div>
                    <div class="dl-row"><dt>No. Telepon</dt><dd>{{ $sale->customer?->phone ?: '-' }}</dd></div>
                    <div class="dl-row"><dt>Dibuat</dt><dd>{{ $sale->created_at->format('d/m/Y H:i') }}</dd></div>
                </dl>
            </div>

            {{-- Detail barang --}}
            <div class="card-box">
                <h2 class="card-title">Detail Barang</h2>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Laptop</th><th class="num">Harga Saat Transaksi</th><th class="num">Jumlah</th><th class="num">Subtotal</th></tr></thead>
                        <tbody>
                            @foreach ($sale->items as $item)
                                <tr>
                                    <td>
                                        <a href="{{ route('products.show', $item->product_id) }}" class="font-medium hover:text-primary">{{ $item->product_name }}</a>
                                        <p class="text-xs text-muted-foreground">{{ $item->product?->product_code }}</p>
                                    </td>
                                    <td class="num">@rupiah($item->selling_price)</td>
                                    <td class="num">{{ $item->quantity }}</td>
                                    <td class="num font-semibold">@rupiah($item->subtotal)</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="border-t border-border"><td colspan="3" class="num font-semibold px-3 py-3">Total Transaksi</td><td class="num font-bold text-primary px-3 py-3">@rupiah($sale->total_amount)</td></tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- Riwayat pembayaran --}}
            <div class="card-box">
                <h2 class="card-title">Riwayat Pembayaran</h2>
                @if ($sale->payments->isEmpty())
                    <p class="text-sm text-muted-foreground">Belum ada pembayaran.</p>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Tanggal</th><th>Metode</th><th>Referensi</th><th class="num">Nominal</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
                            <tbody>
                                @foreach ($sale->payments as $payment)
                                    <tr>
                                        <td>{{ $payment->payment_date->format('d/m/Y H:i') }}</td>
                                        <td>
                                            {{ $payment->payment_method->label() }}
                                            @if ($payment->payment_method->isSimulation())<span class="badge-simulasi ms-1">SIMULASI</span>@endif
                                            @if ($payment->notes)<p class="text-xs text-muted-foreground">{{ $payment->notes }}</p>@endif
                                        </td>
                                        <td class="text-xs font-mono">{{ $payment->reference_number ?: '-' }}</td>
                                        <td class="num font-medium">@rupiah($payment->amount)</td>
                                        <td><span class="{{ $payment->payment_status->badge() }}">{{ $payment->payment_status->label() }}</span></td>
                                        <td class="text-right">
                                            @if ($payment->isPending())
                                                <div class="inline-flex gap-1">
                                                    <a href="{{ route('payments.show', $payment) }}" class="btn-light btn-sm">Buka Simulasi</a>
                                                    <form method="POST" action="{{ route('payments.destroy', $payment) }}" data-confirm="Hapus pembayaran pending @rupiah($payment->amount)?" data-confirm-title="Hapus Pembayaran Pending" data-confirm-ok="Ya, hapus" data-confirm-danger>
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="btn-icon hover:!bg-lighterror hover:!text-error" aria-label="Hapus pembayaran pending"><x-icon name="solar:trash-bin-trash-linear" class="size-4" /></button>
                                                    </form>
                                                </div>
                                            @else
                                                <span class="text-xs text-muted-foreground">{{ $payment->confirmed_at?->format('d/m/Y H:i') }}</span>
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

        {{-- Ringkasan + form pembayaran --}}
        <div class="col-span-12 xl:col-span-4 flex flex-col gap-6">
            <div class="card-box">
                <h2 class="card-title">Ringkasan Pembayaran</h2>
                <dl>
                    <div class="dl-row"><dt>Total Transaksi</dt><dd>@rupiah($sale->total_amount)</dd></div>
                    <div class="dl-row"><dt>Total Dibayar <span class="text-xs">(confirmed)</span></dt><dd class="text-success">@rupiah($paid)</dd></div>
                    @if ($pending > 0)
                        <div class="dl-row"><dt>Pending (belum dihitung)</dt><dd class="text-warning">@rupiah($pending)</dd></div>
                    @endif
                    <div class="dl-row"><dt class="font-semibold text-foreground">Sisa Pembayaran</dt><dd class="text-lg text-error">@rupiah($sale->isCancelled() ? 0 : $remaining)</dd></div>
                </dl>
            </div>

            @if (! $sale->isCancelled() && $remaining > 0)
                <form method="POST" action="{{ route('payments.store', $sale) }}" class="card-box" data-tabs data-tabs-input="payment_method">
                    @csrf
                    <input type="hidden" name="payment_method" value="{{ old('payment_method', 'CASH') }}">
                    <h2 class="card-title">Catat Pembayaran</h2>
                    <div class="tabs w-full" role="tablist">
                        @foreach ($methods as $m)
                            <button type="button" class="tab flex-1 justify-center" role="tab" data-tab="{{ $m->value }}">{{ $m->value === 'CASH' ? 'Cash' : $m->value }}</button>
                        @endforeach
                    </div>

                    <div data-tab-panel="CASH" class="hidden text-sm text-bodytext dark:text-muted-foreground">
                        Admin menerima uang tunai lalu mencatatnya. Pembayaran langsung berstatus <b>Confirmed</b>.
                    </div>
                    <div data-tab-panel="VA" class="hidden">
                        <div class="alert-warning"><x-icon name="solar:info-circle-linear" class="size-5" /><p><b>SIMULASI UAS.</b> Sistem membuat nomor Virtual Account dummy dari {{ config('store.simulation.bank_name') }}. Tidak terhubung ke bank.</p></div>
                    </div>
                    <div data-tab-panel="QRIS" class="hidden">
                        <div class="alert-warning"><x-icon name="solar:info-circle-linear" class="size-5" /><p><b>SIMULASI UAS.</b> Sistem menampilkan QR dummy bertanda SIMULASI yang tidak bisa dipakai untuk membayar.</p></div>
                    </div>

                    <div>
                        <label for="amount" class="form-label">Nominal (Rp)</label>
                        <input id="amount" name="amount" inputmode="numeric" data-rupiah required value="{{ old('amount', $remaining - $pending > 0 ? $remaining - $pending : '') }}" @class(['form-input', 'is-invalid' => $errors->has('amount')])>
                        @error('amount')<p class="form-error">{{ $message }}</p>@else<p class="form-hint">Maksimal @rupiah($remaining - $pending). Isi lebih kecil untuk DP / cicilan.</p>@enderror
                    </div>
                    <div>
                        <label for="notes" class="form-label">Keterangan <span class="text-muted-foreground font-normal">(opsional)</span></label>
                        <input id="notes" name="notes" maxlength="255" value="{{ old('notes') }}" class="form-input" placeholder="Misal: pelunasan">
                    </div>
                    <button type="submit" class="btn-primary h-10 w-full">Lanjutkan Pembayaran</button>
                </form>
            @elseif (! $sale->isCancelled())
                <div class="alert-success"><x-icon name="solar:check-circle-linear" class="size-5" /> Transaksi sudah lunas.</div>
            @endif

            @if (! $sale->isCancelled() && ! $canCancel)
                <p class="text-xs text-muted-foreground">Transaksi yang sudah memiliki pembayaran terkonfirmasi tidak dapat dibatalkan melalui sistem. Pengembalian dana ditangani di luar sistem.</p>
            @endif
        </div>
    </div>

    @if ($canCancel)
        <dialog id="cancel-modal" class="modal" aria-labelledby="cancel-title">
            <form method="POST" action="{{ route('sales.cancel', $sale) }}">
                @csrf @method('PUT')
                <h2 id="cancel-title" class="text-lg font-semibold">Batalkan {{ $sale->invoice_number }}?</h2>
                <p class="mt-2 text-sm text-bodytext dark:text-muted-foreground">
                    Status transaksi menjadi <b>Dibatalkan</b>, stok barang dikembalikan, dan pembayaran pending dihapus. Tindakan ini tidak bisa diurungkan.
                </p>
                <label for="cancel_reason" class="form-label mt-4">Alasan pembatalan <span class="text-muted-foreground font-normal">(opsional)</span></label>
                <input id="cancel_reason" name="cancel_reason" maxlength="255" class="form-input">
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" class="btn-ghost" data-modal-close>Kembali</button>
                    <button type="submit" class="btn-danger">Ya, batalkan</button>
                </div>
            </form>
        </dialog>
    @endif
</x-layouts.app>
