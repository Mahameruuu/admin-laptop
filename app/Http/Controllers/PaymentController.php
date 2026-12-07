<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Http\Requests\PaymentRequest;
use App\Models\Payment;
use App\Models\Sale;
use App\Services\PaymentService;
use App\Support\Rupiah;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    public function store(PaymentRequest $request, Sale $sale): RedirectResponse
    {
        $data = $request->validated();
        $payment = $this->payments->create(
            $sale,
            PaymentMethod::from($data['payment_method']),
            (int) $data['amount'],
            $data['notes'] ?? null,
        );

        if ($payment->isPending()) {
            return redirect()->route('payments.show', $payment)
                ->with('success', 'Halaman simulasi pembayaran dibuat. Tekan tombol konfirmasi setelah pembayaran dianggap diterima.');
        }

        return redirect()->route('sales.show', $sale)
            ->with('success', 'Pembayaran tunai '.Rupiah::format($payment->amount).' berhasil dicatat.');
    }

    /** Halaman simulasi VA / QRIS. */
    public function show(Payment $payment): View|RedirectResponse
    {
        if ($payment->payment_method === PaymentMethod::Cash) {
            return redirect()->route('sales.show', $payment->sale_id);
        }

        $payment->load('sale.customer');

        return view('payments.show', [
            'payment' => $payment,
            'sale' => $payment->sale,
            'storeName' => config('store.name'),
            'bankName' => config('store.simulation.bank_name'),
        ]);
    }

    public function confirm(Payment $payment): RedirectResponse
    {
        $this->payments->confirm($payment);

        return redirect()->route('sales.show', $payment->sale_id)
            ->with('success', 'Simulasi pembayaran '.$payment->payment_method->label().' '
                .Rupiah::format($payment->amount).' berhasil dikonfirmasi.');
    }

    public function destroy(Payment $payment): RedirectResponse
    {
        $saleId = $payment->sale_id;
        $this->payments->deletePending($payment);

        return redirect()->route('sales.show', $saleId)->with('success', 'Pembayaran pending dihapus.');
    }
}
