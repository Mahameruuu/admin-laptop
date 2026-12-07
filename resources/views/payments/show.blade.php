@php($isVa = $payment->payment_method === \App\Enums\PaymentMethod::VirtualAccount)
<x-layouts.app :title="'Simulasi '.$payment->payment_method->label()" :icon="$isVa ? 'solar:card-linear' : 'solar:qr-code-linear'"
    :breadcrumb="['Riwayat Transaksi' => route('sales.index'), $sale->invoice_number => route('sales.show', $sale)]">

    {{-- Label SIMULASI wajib (PRD 2.3 & 7.3) --}}
    <div class="alert-warning mb-6" role="note">
        <x-icon name="solar:danger-triangle-linear" class="size-6 mt-0.5" />
        <div>
            <p class="font-bold">SIMULASI PEMBAYARAN – UNTUK DEMONSTRASI UAS</p>
            <p>
                {{ $isVa ? 'Nomor Virtual Account' : 'Kode QR' }} di bawah ini adalah <b>dummy</b> dan tidak terhubung dengan bank
                atau payment gateway mana pun. <b>Jangan melakukan transfer atau scan pembayaran sungguhan.</b>
                Pembayaran dianggap diterima hanya setelah admin menekan tombol konfirmasi simulasi.
            </p>
        </div>
    </div>

    <div class="grid grid-cols-12 gap-6">
        <div class="col-span-12 lg:col-span-7">
            <div class="card-box items-center text-center">
                <span class="badge-simulasi text-sm px-4">SIMULASI</span>

                @if ($isVa)
                    <div>
                        <p class="text-sm text-muted-foreground">{{ $bankName }} (simulasi)</p>
                        <p class="text-sm text-muted-foreground mt-4">Nomor Virtual Account (dummy)</p>
                        <p class="text-3xl font-bold tracking-widest text-foreground font-mono mt-1">
                            {{ trim(chunk_split($payment->reference_number, 4, ' ')) }}
                        </p>
                        <p class="text-sm mt-2">a.n. <b>{{ $sale->customerName() }}</b></p>
                    </div>
                    <div class="rounded-lg bg-muted/60 px-5 py-3">
                        <p class="text-xs text-muted-foreground">Batas waktu pembayaran (simulasi)</p>
                        <p class="font-semibold">{{ $payment->vaDeadline()->translatedFormat('d F Y, H:i') }} WIB</p>
                    </div>
                @else
                    <div>
                        <p class="text-lg font-bold tracking-widest text-foreground">QRIS <span class="text-xs font-normal text-muted-foreground">(tampilan simulasi)</span></p>
                        <p class="text-sm text-muted-foreground">Merchant: <b>{{ $storeName }}</b></p>
                    </div>
                    <x-qr-dummy :seed="$payment->reference_number" />
                    <p class="text-xs text-muted-foreground">Ref. simulasi: <span class="font-mono">{{ $payment->reference_number }}</span><br>Gambar ini hanya placeholder dan tidak dapat dipindai.</p>
                @endif

                <div>
                    <p class="text-sm text-muted-foreground">Nominal pembayaran</p>
                    <p class="text-3xl font-bold text-primary">@rupiah($payment->amount)</p>
                </div>

                <div class="flex items-center gap-2">
                    <span class="text-sm text-muted-foreground">Status:</span>
                    <span class="{{ $payment->payment_status->badge() }}">{{ $payment->payment_status->label() }}</span>
                </div>

                @if ($payment->isPending() && ! $sale->isCancelled())
                    <form method="POST" action="{{ route('payments.confirm', $payment) }}" class="w-full max-w-sm"
                        data-confirm="Konfirmasi bahwa pembayaran simulasi {{ $payment->payment_method->label() }} sebesar @rupiah($payment->amount) untuk {{ $sale->invoice_number }} sudah diterima?"
                        data-confirm-title="Simulasi Konfirmasi Pembayaran" data-confirm-ok="Ya, konfirmasi">
                        @csrf
                        <button type="submit" class="btn-success h-11 w-full">
                            <x-icon name="solar:check-circle-linear" class="size-5" /> Simulasi Konfirmasi Pembayaran
                        </button>
                    </form>
                @elseif (! $payment->isPending())
                    <div class="alert-success"><x-icon name="solar:check-circle-linear" class="size-5" /> Dikonfirmasi pada {{ $payment->confirmed_at->format('d/m/Y H:i') }}</div>
                    <a href="{{ route('sales.receipt', $payment->sale_id) }}" class="btn-light h-10 w-full">
                        <x-icon name="solar:printer-linear" class="size-4" /> Cetak Nota
                    </a>
                @endif
            </div>
        </div>

        <div class="col-span-12 lg:col-span-5">
            <div class="card-box">
                <h2 class="card-title">Informasi Transaksi</h2>
                <dl>
                    <div class="dl-row"><dt>No. Transaksi</dt><dd><a href="{{ route('sales.show', $sale) }}" class="text-primary hover:underline">{{ $sale->invoice_number }}</a></dd></div>
                    <div class="dl-row"><dt>Pelanggan</dt><dd>{{ $sale->customerName() }}</dd></div>
                    <div class="dl-row"><dt>Total Transaksi</dt><dd>@rupiah($sale->total_amount)</dd></div>
                    <div class="dl-row"><dt>Sudah Dibayar</dt><dd>@rupiah($sale->paidAmount())</dd></div>
                    <div class="dl-row"><dt>Status Pembayaran</dt><dd><span class="{{ $sale->payment_status->badge() }}">{{ $sale->payment_status->label() }}</span></dd></div>
                </dl>
                <a href="{{ route('sales.show', $sale) }}" class="btn-ghost">&larr; Kembali ke detail transaksi</a>
                <img src="{{ asset('images/payment.svg') }}" alt="" class="mx-auto w-48 opacity-90">
            </div>
        </div>
    </div>
</x-layouts.app>
