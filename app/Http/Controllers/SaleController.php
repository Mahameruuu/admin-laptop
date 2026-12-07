<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\SalePaymentStatus;
use App\Enums\TransactionStatus;
use App\Http\Requests\SaleRequest;
use App\Models\Product;
use App\Models\Sale;
use App\Services\SaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function __construct(private SaleService $sales) {}

    /** Pilihan dropdown status di halaman riwayat: kunci URL => label. */
    public const STATUS_FILTERS = [
        'tagihan' => 'Perlu Ditagih (Belum Lunas + DP)',
        'belum_lunas' => 'Belum Lunas',
        'dp' => 'DP',
        'lunas' => 'Lunas',
        'dibatalkan' => 'Dibatalkan',
    ];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_keys(self::STATUS_FILTERS))],
        ]);

        $q = trim($filters['q'] ?? '');
        $like = '%'.addcslashes($q, '%_\\').'%';

        $sales = Sale::with('customer')->withPaidAmount()
            ->when($q !== '', fn ($s) => $s->where(fn ($w) => $w
                ->where('invoice_number', 'like', $like)
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $like))))
            ->when($filters['status'] ?? null, fn ($s, $status) => $this->applyStatusFilter($s, $status))
            ->latest('transaction_date')->latest('id')
            ->paginate(10)->withQueryString();

        $byPayment = Sale::valid()->selectRaw('payment_status, COUNT(*) as n')->groupBy('payment_status')
            ->toBase()->pluck('n', 'payment_status');
        $counts = [
            'semua' => Sale::count(),
            'belum_lunas' => (int) ($byPayment[SalePaymentStatus::Unpaid->value] ?? 0),
            'dp' => (int) ($byPayment[SalePaymentStatus::DownPayment->value] ?? 0),
            'lunas' => (int) ($byPayment[SalePaymentStatus::Paid->value] ?? 0),
            'dibatalkan' => Sale::where('transaction_status', TransactionStatus::Cancelled->value)->count(),
        ];
        $counts['tagihan'] = $counts['belum_lunas'] + $counts['dp'];

        return view('sales.index', compact('sales', 'filters', 'counts'));
    }

    private function applyStatusFilter(Builder $sales, string $status): Builder
    {
        if ($status === 'dibatalkan') {
            return $sales->where('transaction_status', TransactionStatus::Cancelled->value);
        }

        $payment = match ($status) {
            'tagihan' => [SalePaymentStatus::Unpaid->value, SalePaymentStatus::DownPayment->value],
            'belum_lunas' => [SalePaymentStatus::Unpaid->value],
            'dp' => [SalePaymentStatus::DownPayment->value],
            'lunas' => [SalePaymentStatus::Paid->value],
        };

        return $sales->valid()->whereIn('payment_status', $payment);
    }

    public function create(Request $request): View
    {
        $products = Product::sellable()->orderBy('name')
            ->get(['id', 'product_code', 'name', 'brand', 'selling_price', 'stock']);

        return view('sales.create', [
            'products' => $products,
            'methods' => PaymentMethod::cases(),
            // Pilihan barang dari halaman detail barang (?product=ID).
            'preselect' => $request->integer('product') ?: null,
        ]);
    }

    public function store(SaleRequest $request): RedirectResponse
    {
        $sale = $this->sales->create($request->validated());

        $pending = $sale->payments()->where('payment_status', 'PENDING')->first();
        if ($pending) {
            return redirect()->route('payments.show', $pending)
                ->with('success', "Transaksi {$sale->invoice_number} berhasil dibuat. Lanjutkan simulasi pembayaran.");
        }

        return redirect()->route('sales.show', $sale)
            ->with('success', "Transaksi {$sale->invoice_number} berhasil dibuat.");
    }

    public function show(Sale $sale): View
    {
        $sale->load(['customer', 'items.product', 'payments']);
        $paid = $sale->paidAmount();
        $pending = $sale->payments->where('payment_status.value', 'PENDING')->sum('amount');

        return view('sales.show', [
            'sale' => $sale,
            'paid' => $paid,
            'pending' => $pending,
            'remaining' => max(0, $sale->total_amount - $paid),
            'methods' => PaymentMethod::cases(),
            'canCancel' => ! $sale->isCancelled() && $paid === 0,
        ]);
    }

    /**
     * Nota / struk transaksi untuk dicetak (atau disimpan PDF dari dialog cetak browser).
     * ?format=a4 (printer biasa, default) atau ?format=struk (printer kasir thermal 80mm).
     */
    public function receipt(Request $request, Sale $sale): View
    {
        $format = $request->validate(['format' => ['nullable', Rule::in(['a4', 'struk'])]])['format'] ?? 'a4';
        $sale->load(['customer', 'items.product', 'payments' => fn ($q) => $q->reorder()->oldest('payment_date')->oldest('id')]);

        $confirmed = $sale->payments->where('payment_status', PaymentStatus::Confirmed);
        $paid = (int) $confirmed->sum('amount');

        return view('sales.receipt', [
            'sale' => $sale,
            'format' => $format,
            'confirmed' => $confirmed,
            'pending' => $sale->payments->where('payment_status', PaymentStatus::Pending),
            'paid' => $paid,
            'remaining' => $sale->isCancelled() ? 0 : max(0, $sale->total_amount - $paid),
        ]);
    }

    public function cancel(Request $request, Sale $sale): RedirectResponse
    {
        $data = $request->validate(['cancel_reason' => ['nullable', 'string', 'max:255']]);
        $this->sales->cancel($sale, $data['cancel_reason'] ?? null);

        return redirect()->route('sales.show', $sale)
            ->with('success', "Transaksi {$sale->invoice_number} dibatalkan dan stok sudah dikembalikan.");
    }
}
