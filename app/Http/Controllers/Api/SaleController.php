<?php

namespace App\Http\Controllers\Api;

use App\Enums\PaymentMethod;
use App\Enums\SalePaymentStatus;
use App\Enums\TransactionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentRequest;
use App\Http\Requests\SaleRequest;
use App\Http\Resources\PaymentResource;
use App\Http\Resources\SaleResource;
use App\Models\Payment;
use App\Models\Sale;
use App\Services\PaymentService;
use App\Services\SaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SaleController extends Controller
{
    public function __construct(private SaleService $sales, private PaymentService $payments) {}

    public function index(Request $request)
    {
        $f = $request->validate([
            'payment_status' => ['nullable', Rule::enum(SalePaymentStatus::class)],
            'transaction_status' => ['nullable', Rule::enum(TransactionStatus::class)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $sales = Sale::with('customer')->withPaidAmount()
            ->when($f['payment_status'] ?? null, fn ($q, $v) => $q->where('payment_status', $v))
            ->when($f['transaction_status'] ?? null, fn ($q, $v) => $q->where('transaction_status', $v))
            ->latest('transaction_date')->latest('id')
            ->paginate($f['per_page'] ?? 15);

        return SaleResource::collection($sales);
    }

    public function show(Sale $sale): SaleResource
    {
        return new SaleResource($sale->load(['customer', 'items', 'payments']));
    }

    public function store(SaleRequest $request): JsonResponse
    {
        $sale = $this->sales->create($request->validated());

        return (new SaleResource($sale->load(['customer', 'items', 'payments'])))->response()->setStatusCode(201);
    }

    public function cancel(Request $request, Sale $sale): SaleResource
    {
        $data = $request->validate(['cancel_reason' => ['nullable', 'string', 'max:255']]);

        return new SaleResource($this->sales->cancel($sale, $data['cancel_reason'] ?? null)->load(['customer', 'items', 'payments']));
    }

    public function payments(Sale $sale)
    {
        return PaymentResource::collection($sale->payments()->get());
    }

    public function storePayment(PaymentRequest $request, Sale $sale): JsonResponse
    {
        $data = $request->validated();
        $payment = $this->payments->create($sale, PaymentMethod::from($data['payment_method']), (int) $data['amount'], $data['notes'] ?? null);

        return (new PaymentResource($payment))->response()->setStatusCode(201);
    }

    public function confirmPayment(Payment $payment): PaymentResource
    {
        return new PaymentResource($this->payments->confirm($payment));
    }
}
