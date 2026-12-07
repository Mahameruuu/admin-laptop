<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\SalePaymentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Payment;
use App\Models\Sale;
use App\Support\Rupiah;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Pembayaran Cash, Virtual Account (simulasi), dan QRIS (simulasi).
 * PRD 3.5: tidak ada payment gateway; VA/QRIS dikonfirmasi manual oleh admin.
 */
class PaymentService
{
    public function create(Sale $sale, PaymentMethod $method, int $amount, ?string $notes = null): Payment
    {
        if ($amount <= 0) {
            throw new BusinessRuleException('Nominal pembayaran harus lebih dari nol.', 'amount');
        }

        return DB::transaction(function () use ($sale, $method, $amount, $notes) {
            $locked = $this->lockSale($sale);
            $this->ensurePayable($locked);

            $confirmed = $this->sumByStatus($locked, PaymentStatus::Confirmed);
            $pending = $this->sumByStatus($locked, PaymentStatus::Pending);
            $remaining = $locked->total_amount - $confirmed;

            if ($amount > $remaining) {
                throw new BusinessRuleException(
                    'Nominal pembayaran '.Rupiah::format($amount).' melebihi sisa pembayaran '.Rupiah::format($remaining).'.',
                    'amount'
                );
            }
            if ($amount > $remaining - $pending) {
                throw new BusinessRuleException(
                    'Masih ada pembayaran pending sebesar '.Rupiah::format($pending)
                    .'. Konfirmasi atau hapus pembayaran pending tersebut terlebih dahulu.',
                    'amount'
                );
            }

            $payment = new Payment([
                'payment_date' => now(),
                'amount' => $amount,
                'payment_method' => $method,
                'reference_number' => $this->simulationReference($method, $locked),
                'notes' => $notes,
            ]);
            $payment->sale()->associate($locked);

            if ($method === PaymentMethod::Cash) {
                // Cash dicatat langsung oleh admin -> langsung terkonfirmasi.
                $payment->payment_status = PaymentStatus::Confirmed;
                $payment->confirmed_at = now();
            } else {
                // VA / QRIS: menunggu tombol "Simulasi Konfirmasi Pembayaran".
                $payment->payment_status = PaymentStatus::Pending;
            }
            $payment->save();

            $this->recalculate($locked);

            return $payment;
        }, 3);
    }

    public function confirm(Payment $payment): Payment
    {
        return DB::transaction(function () use ($payment) {
            $sale = $this->lockSale($payment->sale);
            /** @var Payment $locked */
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isPending()) {
                throw new BusinessRuleException('Pembayaran ini sudah dikonfirmasi sebelumnya.');
            }
            if ($sale->isCancelled()) {
                throw new BusinessRuleException('Transaksi sudah dibatalkan, pembayaran tidak dapat dikonfirmasi.');
            }

            $confirmed = $this->sumByStatus($sale, PaymentStatus::Confirmed);
            if ($confirmed + $locked->amount > $sale->total_amount) {
                throw new BusinessRuleException('Konfirmasi ditolak: total pembayaran akan melebihi total transaksi.');
            }

            $locked->payment_status = PaymentStatus::Confirmed;
            $locked->confirmed_at = now();
            $locked->payment_date = now();
            $locked->save();

            $this->recalculate($sale);

            return $locked;
        }, 3);
    }

    /** Hanya pembayaran PENDING yang boleh dihapus (belum ada uang masuk). */
    public function deletePending(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $sale = $this->lockSale($payment->sale);
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isPending()) {
                throw new BusinessRuleException('Pembayaran yang sudah dikonfirmasi tidak dapat dihapus.');
            }
            $locked->delete();
            $this->recalculate($sale);
        }, 3);
    }

    /** Status pembayaran hanya dihitung dari pembayaran CONFIRMED (pending diabaikan). */
    public function recalculate(Sale $sale): void
    {
        $paid = $this->sumByStatus($sale, PaymentStatus::Confirmed);
        $sale->payment_status = SalePaymentStatus::fromAmounts($sale->total_amount, $paid);
        $sale->save();
    }

    private function lockSale(Sale $sale): Sale
    {
        return Sale::whereKey($sale->id)->lockForUpdate()->firstOrFail();
    }

    private function ensurePayable(Sale $sale): void
    {
        if ($sale->isCancelled()) {
            throw new BusinessRuleException('Transaksi sudah dibatalkan, tidak dapat menerima pembayaran.');
        }
        if ($sale->payment_status === SalePaymentStatus::Paid) {
            throw new BusinessRuleException('Transaksi sudah lunas.');
        }
    }

    private function sumByStatus(Sale $sale, PaymentStatus $status): int
    {
        return (int) Payment::where('sale_id', $sale->id)->where('payment_status', $status->value)->sum('amount');
    }

    /** Nomor VA / referensi QRIS dummy. Bukan nomor rekening atau QRIS sungguhan. */
    private function simulationReference(PaymentMethod $method, Sale $sale): ?string
    {
        return match ($method) {
            PaymentMethod::Cash => null,
            PaymentMethod::VirtualAccount => config('store.simulation.va_prefix')
                .str_pad((string) $sale->id, 6, '0', STR_PAD_LEFT)
                .str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT),
            PaymentMethod::Qris => 'SIM-QRIS-'.strtoupper(Str::random(10)),
        };
    }
}
