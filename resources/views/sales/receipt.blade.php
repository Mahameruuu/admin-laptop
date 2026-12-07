{{--
    Nota / struk transaksi. Halaman berdiri sendiri (tanpa sidebar) agar hasil cetak bersih.
    $format: 'a4' (printer biasa / simpan PDF) atau 'struk' (printer kasir thermal 80mm).
--}}
@php
    $struk = $format === 'struk';
    $store = config('store');
    $statusLabel = $sale->isCancelled() ? 'DIBATALKAN' : strtoupper($sale->payment_status->label());
    $statusClass = $sale->isCancelled() ? 'is-cancelled' : 'is-'.strtolower($sale->payment_status->value);
    $tgl = fn ($d) => $d?->format('d/m/Y H:i');
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Nota {{ $sale->invoice_number }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/js/receipt.js'])
    <style>
        :root { --ink: #1f2937; --muted: #6b7280; --line: #e5e7eb; --primary: #5d87ff; }
        * { box-sizing: border-box; }
        html, body { margin: 0; background: #f3f4f6; color: var(--ink); }
        body { font: 13px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }

        .toolbar { position: sticky; top: 0; z-index: 1; display: flex; flex-wrap: wrap; gap: 8px; align-items: center;
                   justify-content: center; padding: 12px; background: #fff; border-bottom: 1px solid var(--line); }
        .toolbar a, .toolbar button { display: inline-flex; align-items: center; gap: 6px; height: 36px; padding: 0 14px;
                   border-radius: 6px; border: 1px solid var(--line); background: #fff; color: var(--ink);
                   font: 500 13px system-ui, sans-serif; text-decoration: none; cursor: pointer; }
        .toolbar .seg { display: inline-flex; }
        .toolbar .seg a { border-radius: 0; }
        .toolbar .seg a:first-child { border-radius: 6px 0 0 6px; }
        .toolbar .seg a:last-child { border-radius: 0 6px 6px 0; border-left: 0; }
        .toolbar .seg a[aria-current] { background: var(--primary); border-color: var(--primary); color: #fff; }
        .toolbar .print { background: var(--primary); border-color: var(--primary); color: #fff; }
        .toolbar .spacer { flex: 1; }

        .paper { background: #fff; margin: 24px auto; padding: 40px; width: 210mm; max-width: calc(100% - 24px);
                 box-shadow: 0 1px 3px rgba(0,0,0,.08); }
        .head { display: flex; justify-content: space-between; gap: 24px; padding-bottom: 16px; border-bottom: 2px solid var(--ink); }
        .store-name { font-size: 20px; font-weight: 700; margin: 0; }
        .muted { color: var(--muted); }
        .doc-title { text-align: right; }
        .doc-title h1 { margin: 0; font-size: 18px; letter-spacing: .08em; }
        .stamp { display: inline-block; margin-top: 6px; padding: 2px 10px; border: 2px solid; border-radius: 4px;
                 font-weight: 700; font-size: 12px; letter-spacing: .06em; }
        .is-lunas { color: #13a36b; } .is-dp { color: #c98a00; } .is-belum_lunas, .is-cancelled { color: #e2453c; }

        .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 4px 32px; margin: 16px 0; }
        .meta div { display: flex; gap: 8px; } .meta dt { width: 110px; color: var(--muted); } .meta dd { margin: 0; font-weight: 500; }

        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 8px 6px; text-align: left; vertical-align: top; }
        thead th { border-bottom: 1px solid var(--ink); font-size: 12px; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); }
        tbody td { border-bottom: 1px solid var(--line); }
        .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .code { display: block; font-size: 11px; color: var(--muted); }

        .bottom { display: grid; grid-template-columns: 1fr 280px; gap: 32px; margin-top: 16px; }
        .totals div { display: flex; justify-content: space-between; padding: 4px 0; }
        .totals .grand { border-top: 2px solid var(--ink); margin-top: 4px; padding-top: 8px; font-size: 15px; font-weight: 700; }
        .totals .due { font-weight: 700; color: #e2453c; }
        .section-title { margin: 0 0 6px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); }
        .pay-list td { padding: 4px 0; border: 0; }
        .note { margin-top: 6px; font-size: 11px; color: var(--muted); }
        .sign { display: grid; grid-template-columns: 1fr 1fr; gap: 32px; margin-top: 40px; text-align: center; }
        .sign .line { margin-top: 56px; border-top: 1px solid var(--ink); padding-top: 4px; }
        .foot { margin-top: 28px; padding-top: 12px; border-top: 1px dashed var(--line); text-align: center; color: var(--muted); font-size: 12px; }
        .cancel-box { margin: 12px 0; padding: 8px 12px; border: 1px solid #e2453c; color: #e2453c; border-radius: 4px; }

        /* ===== Struk 80mm (printer kasir thermal) ===== */
        .struk .paper { width: 80mm; padding: 4mm 4mm 6mm; font: 12px/1.4 ui-monospace, "SFMono-Regular", Menlo, Consolas, monospace; }
        .struk .head { display: block; text-align: center; border-bottom: 1px dashed var(--ink); padding-bottom: 6px; }
        .struk .store-name { font-size: 15px; }
        .struk .doc-title { text-align: center; margin-top: 6px; }
        .struk .doc-title h1 { font-size: 13px; }
        .struk .stamp { font-size: 11px; padding: 0 6px; border-width: 1px; }
        .struk .meta { display: block; margin: 6px 0; } .struk .meta dt { width: 62px; }
        .struk .items { border-top: 1px dashed var(--ink); border-bottom: 1px dashed var(--ink); padding: 4px 0; }
        .struk .item { padding: 3px 0; } .struk .item-line { display: flex; justify-content: space-between; gap: 8px; }
        .struk .bottom { display: block; margin-top: 4px; }
        .struk .totals .grand { border-top: 1px dashed var(--ink); font-size: 13px; }
        .struk .payments { margin-top: 2px; }
        .struk .foot { border-top: 1px dashed var(--ink); margin-top: 8px; padding-top: 6px; font-size: 11px; }

        @media print {
            html, body { background: #fff; }
            .toolbar { display: none !important; }
            .paper { margin: 0; box-shadow: none; width: auto; max-width: none; padding: 0; }
            .struk .paper { width: 72mm; padding: 0; }
            * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
        @page { size: {{ $struk ? '80mm auto' : 'A4' }}; margin: {{ $struk ? '4mm' : '14mm' }}; }
        @media (max-width: 640px) { .paper:not(.struk .paper) { padding: 20px; } .meta, .bottom { grid-template-columns: 1fr; } .head { flex-direction: column; } .doc-title { text-align: left; } }
    </style>
</head>
<body @class(['struk' => $struk])>
    <nav class="toolbar" aria-label="Aksi nota">
        <a href="{{ route('sales.show', $sale) }}">&larr; Kembali</a>
        <span class="spacer"></span>
        <span class="seg" role="group" aria-label="Ukuran kertas">
            <a href="{{ route('sales.receipt', [$sale, 'format' => 'a4']) }}" @if (! $struk) aria-current="true" @endif>Kertas A4</a>
            <a href="{{ route('sales.receipt', [$sale, 'format' => 'struk']) }}" @if ($struk) aria-current="true" @endif>Struk 80mm</a>
        </span>
        <button type="button" class="print" data-print>Cetak / Simpan PDF</button>
    </nav>

    <main class="paper">
        <header class="head">
            <div>
                <p class="store-name">{{ $store['name'] }}</p>
                @if ($store['address'])<div class="muted">{{ $store['address'] }}</div>@endif
                @if ($store['phone'])<div class="muted">Telp. {{ $store['phone'] }}</div>@endif
            </div>
            <div class="doc-title">
                <h1>{{ $struk ? 'STRUK PENJUALAN' : 'NOTA PENJUALAN' }}</h1>
                <span class="stamp {{ $statusClass }}">{{ $statusLabel }}</span>
            </div>
        </header>

        <dl class="meta">
            <div><dt>No. Nota</dt><dd>{{ $sale->invoice_number }}</dd></div>
            <div><dt>Tanggal</dt><dd>{{ $tgl($sale->transaction_date) }}</dd></div>
            <div><dt>Pelanggan</dt><dd>{{ $sale->customerName() }}</dd></div>
            @if ($sale->customer?->phone)<div><dt>Telepon</dt><dd>{{ $sale->customer->phone }}</dd></div>@endif
            <div><dt>Kasir</dt><dd>{{ auth()->user()->name }}</dd></div>
        </dl>

        @if ($sale->isCancelled())
            <div class="cancel-box">Transaksi ini <b>DIBATALKAN</b> pada {{ $tgl($sale->cancelled_at) }}.@if ($sale->cancel_reason) Alasan: {{ $sale->cancel_reason }}@endif</div>
        @endif

        {{-- Daftar barang --}}
        @if ($struk)
            <div class="items">
                @foreach ($sale->items as $item)
                    <div class="item">
                        <div>{{ $item->product_name }}</div>
                        <div class="item-line"><span>{{ $item->quantity }} x {{ number_format($item->selling_price, 0, ',', '.') }}</span><span class="num">{{ number_format($item->subtotal, 0, ',', '.') }}</span></div>
                    </div>
                @endforeach
            </div>
        @else
            <table>
                <thead><tr><th style="width:40px">No</th><th>Barang</th><th class="num" style="width:60px">Qty</th><th class="num">Harga</th><th class="num">Subtotal</th></tr></thead>
                <tbody>
                    @foreach ($sale->items as $i => $item)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>{{ $item->product_name }}@if ($item->product?->product_code)<span class="code">{{ $item->product->product_code }}</span>@endif</td>
                            <td class="num">{{ $item->quantity }}</td>
                            <td class="num">@rupiah($item->selling_price)</td>
                            <td class="num">@rupiah($item->subtotal)</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div class="bottom">
            {{-- Riwayat pembayaran --}}
            <div class="payments">
                <p class="section-title">Pembayaran</p>
                @if ($confirmed->isEmpty() && $pending->isEmpty())
                    <div class="muted">Belum ada pembayaran.</div>
                @else
                    <table class="pay-list">
                        @foreach ($confirmed as $p)
                            <tr>
                                <td>{{ $p->confirmed_at?->format('d/m/Y') ?? $p->payment_date->format('d/m/Y') }} &middot; {{ $p->payment_method->label() }}</td>
                                <td class="num">@rupiah($p->amount)</td>
                            </tr>
                        @endforeach
                        @foreach ($pending as $p)
                            <tr class="muted">
                                <td>{{ $p->payment_date->format('d/m/Y') }} &middot; {{ $p->payment_method->label() }} (menunggu konfirmasi)</td>
                                <td class="num">@rupiah($p->amount)</td>
                            </tr>
                        @endforeach
                    </table>
                    @if ($pending->isNotEmpty())<p class="note">Pembayaran yang menunggu konfirmasi belum dihitung sebagai dibayar.</p>@endif
                    @if ($sale->payments->contains(fn ($p) => $p->payment_method->isSimulation()))
                        <p class="note">VA / QRIS adalah pembayaran simulasi (bukan transaksi bank sungguhan).</p>
                    @endif
                @endif
            </div>

            {{-- Total --}}
            <div class="totals">
                <div class="grand"><span>Total</span><span class="num">@rupiah($sale->total_amount)</span></div>
                <div><span>Dibayar</span><span class="num">@rupiah($paid)</span></div>
                @if (! $sale->isCancelled())
                    <div class="{{ $remaining > 0 ? 'due' : '' }}"><span>Sisa</span><span class="num">@rupiah($remaining)</span></div>
                @endif
            </div>
        </div>

        @unless ($struk)
            <div class="sign">
                <div>Pelanggan<div class="line">{{ $sale->customerName() }}</div></div>
                <div>Hormat kami<div class="line">{{ auth()->user()->name }}</div></div>
            </div>
        @endunless

        <footer class="foot">
            {{ $store['receipt_footer'] }}<br>
            Dicetak {{ now()->format('d/m/Y H:i') }}
        </footer>
    </main>
</body>
</html>
