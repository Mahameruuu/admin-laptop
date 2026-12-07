<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Sale */
class SaleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $paid = $this->paidAmount();

        return [
            'id' => $this->id,
            'invoice_number' => $this->invoice_number,
            'transaction_date' => $this->transaction_date?->toIso8601String(),
            'customer' => $this->whenLoaded('customer', fn () => $this->customer ? [
                'id' => $this->customer->id,
                'name' => $this->customer->name,
                'phone' => $this->customer->phone,
            ] : null),
            'total_amount' => $this->total_amount,
            'total_paid' => $paid,
            'remaining_amount' => max(0, $this->total_amount - $paid),
            'payment_status' => $this->payment_status->value,
            'transaction_status' => $this->transaction_status->value,
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'cancel_reason' => $this->cancel_reason,
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($i) => [
                'product_id' => $i->product_id,
                'product_name' => $i->product_name,
                'quantity' => $i->quantity,
                'selling_price' => $i->selling_price,
                'subtotal' => $i->subtotal,
            ])),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
        ];
    }
}
