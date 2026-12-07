<x-layouts.app title="Riwayat Transaksi" icon="solar:bill-list-linear">

    <div class="card-box">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="card-title">Daftar Transaksi Penjualan</h2>
                <p class="text-sm text-muted-foreground">Klik nomor transaksi untuk melihat detail, pembayaran, atau membatalkan.</p>
            </div>
            <a href="{{ route('sales.create') }}" class="btn-primary"><x-icon name="tabler:plus" class="size-4" /> Transaksi Baru</a>
        </div>

        {{-- Filter: status (dropdown) + pencarian, satu baris --}}
        <form method="GET" action="{{ route('sales.index') }}" class="flex flex-col gap-3 md:flex-row md:items-end" role="search">
            <div class="md:w-72">
                <label for="status" class="form-label">Status</label>
                <select id="status" name="status" class="form-input" data-auto-submit>
                    <option value="">Semua transaksi ({{ $counts['semua'] }})</option>
                    @foreach (\App\Http\Controllers\SaleController::STATUS_FILTERS as $key => $label)
                        <option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }} ({{ $counts[$key] }})</option>
                    @endforeach
                </select>
            </div>
            <div class="flex-1">
                <label for="q" class="form-label">Cari</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="Nomor transaksi atau nama pelanggan..." class="form-input">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn-primary h-10"><x-icon name="solar:magnifer-linear" class="size-4" /> Cari</button>
                @if ($filters)<a href="{{ route('sales.index') }}" class="btn-ghost h-10">Reset</a>@endif
            </div>
        </form>

        @if ($sales->isEmpty())
            <x-empty title="Transaksi tidak ditemukan" message="Belum ada transaksi atau tidak ada yang cocok dengan filter.">
                <a href="{{ route('sales.create') }}" class="btn-primary">Buat Transaksi</a>
            </x-empty>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>No. Transaksi</th><th>Tanggal</th><th>Pelanggan</th><th class="num">Total</th><th class="num">Dibayar</th><th class="num">Sisa</th><th>Pembayaran</th><th>Transaksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($sales as $sale)
                            @php($paid = $sale->paidAmount())
                            <tr @class(['opacity-60' => $sale->isCancelled()])>
                                <td><a href="{{ route('sales.show', $sale) }}" class="text-primary font-semibold hover:underline">{{ $sale->invoice_number }}</a></td>
                                <td>{{ $sale->transaction_date->format('d/m/Y H:i') }}</td>
                                <td>{{ $sale->customerName() }}</td>
                                <td class="num font-medium">@rupiah($sale->total_amount)</td>
                                <td class="num">@rupiah($paid)</td>
                                <td class="num">@rupiah($sale->isCancelled() ? 0 : max(0, $sale->total_amount - $paid))</td>
                                <td><span class="{{ $sale->payment_status->badge() }}">{{ $sale->payment_status->label() }}</span></td>
                                <td><span class="{{ $sale->transaction_status->badge() }}">{{ $sale->transaction_status->label() }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $sales->links() }}
        @endif
    </div>
</x-layouts.app>
