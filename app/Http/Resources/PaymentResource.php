<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Payment */
class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sale_id' => $this->sale_id,
            'payment_date' => $this->payment_date?->toIso8601String(),
            'amount' => $this->amount,
            'payment_method' => $this->payment_method->value,
            'payment_status' => $this->payment_status->value,
            'is_simulation' => $this->payment_method->isSimulation(),
            'reference_number' => $this->reference_number,
            'notes' => $this->notes,
            'confirmed_at' => $this->confirmed_at?->toIso8601String(),
        ];
    }
}
