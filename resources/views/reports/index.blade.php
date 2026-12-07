<x-layouts.app title="Laporan Penjualan" icon="solar:chart-2-linear">
    {{-- Filter --}}
    <form method="GET" action="{{ route('reports.index') }}" class="card-box mb-6 no-print">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            <div class="md:col-span-3">
                <label for="date_from" class="form-label">Tanggal awal</label>
                <input id="date_from" name="date_from" type="date" value="{{ $filters['date_from'] }}" class="form-input">
            </div>
            <div class="md:col-span-3">
                <label for="date_to" class="form-label">Tanggal akhir</label>
                <input id="date_to" name="date_to" type="date" value="{{ $filters['date_to'] }}" class="form-input">
            </div>
            <div class="md:col-span-2">
                <label for="payment_status" class="form-label">Status pembayaran</label>
                <select id="payment_status" name="payment_status" class="form-input">
                    <option value="">Semua</option>
                    @foreach ($statuses as $v => $l)<option value="{{ $v }}" @selected($filters['payment_status'] === $v)>{{ $l }}</option>@endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <label for="payment_method" class="form-label">Metode</label>
                <select id="payment_method" name="payment_method" class="form-input">
                    <option value="">Semua</option>
                    @foreach ($methods as $v => $l)<option value="{{ $v }}" @selected($filters['payment_method'] === $v)>{{ $l }}</option>@endforeach
                </select>
            </div>
            <div class="md:col-span-2 flex gap-2">
                <button type="submit" class="btn-primary flex-1">Terapkan</button>
                <a href="{{ route('reports.index') }}" class="btn-ghost">Reset</a>
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-muted-foreground">Transaksi dibatalkan tidak dihitung. Filter metode = transaksi yang memiliki pembayaran terkonfirmasi dengan metode tersebut.</p>
            <a href="{{ route('reports.export', array_filter($filters)) }}" class="btn-light btn-sm"><x-icon name="solar:download-linear" class="size-4" /> Unduh CSV (Excel)</a>
        </div>
    </form>

    <div class="mb-4">
        <h2 class="card-title">
            Periode:
            {{ $filters['date_from'] ? \Illuminate\Support\Carbon::parse($filters['date_from'])->translatedFormat('d M Y') : 'awal' }}
            &ndash;
            {{ $filters['date_to'] ? \Illuminate\Support\Carbon::parse($filters['date_to'])->translatedFormat('d M Y') : 'sekarang' }}
        </h2>
    </div>

    {{-- Ringkasan laporan --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-5 gap-6 mb-6">
        <x-stat label="Transaksi valid" :value="number_format($summary['transactions'], 0, ',', '.')" icon="solar:bill-list-linear" color="primary" />
        <x-stat label="Laptop terjual" :value="number_format($summary['items_sold'], 0, ',', '.').' unit'" icon="solar:laptop-minimalistic-linear" color="secondary" />
        <x-stat label="Total nilai penjualan" :value="\App\Support\Rupiah::format($summary['total_sales'])" icon="solar:tag-price-linear" color="info" />
        <x-stat label="Pembayaran diterima" :value="\App\Support\Rupiah::format($summary['total_received'])" icon="solar:wallet-money-linear" color="success" />
        <x-stat label="Sisa pembayaran" :value="\App\Support\Rupiah::format($summary['total_remaining'])" icon="solar:hourglass-linear" color="error" />
    </div>

    <div class="card-box">
        <h2 class="card-title">Rincian Transaksi</h2>
        @if ($sales->isEmpty())
            <x-empty title="Tidak ada transaksi" message="Tidak ada transaksi valid pada periode/filter ini." />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>No. Transaksi</th><th>Tanggal</th><th>Pelanggan</th><th class="num">Qty</th><th class="num">Total</th><th class="num">Dibayar</th><th class="num">Sisa</th><th>Metode</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($sales as $sale)
                            @php($paid = $sale->paidAmount())
                            <tr>
                                <td><a href="{{ route('sales.show', $sale) }}" class="text-primary font-medium hover:underline">{{ $sale->invoice_number }}</a></td>
                                <td>{{ $sale->transaction_date->format('d/m/Y') }}</td>
                                <td>{{ $sale->customerName() }}</td>
                                <td class="num">{{ (int) $sale->items_quantity }}</td>
                                <td class="num">@rupiah($sale->total_amount)</td>
                                <td class="num">@rupiah($paid)</td>
                                <td class="num">@rupiah(max(0, $sale->total_amount - $paid))</td>
                                <td class="text-xs">{{ \App\Services\ReportService::methodsLabel($sale) }}</td>
                                <td><span class="{{ $sale->payment_status->badge() }}">{{ $sale->payment_status->label() }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $sales->links() }}
        @endif
    </div>
</x-layouts.app>
