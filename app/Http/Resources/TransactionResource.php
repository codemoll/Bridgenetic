<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * TransactionResource transforms transaction data for merchant-facing API responses.
 *
 * Excludes provider-specific fields: flutterwave_reference, provider_transaction_id,
 * provider_name, provider_payload, provider_reference.
 *
 * Exposes only platform-defined fields: transaction_reference, amount, currency,
 * status, type, fee, net_amount, and timestamps.
 */
class TransactionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'transaction_reference' => $this->transaction_reference,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'status' => $this->status,
            'type' => $this->type,
            'fee' => $this->fee,
            'net_amount' => $this->net_amount,
            'payer_name' => $this->payer_name,
            'payer_bank' => $this->payer_bank,
            'narration' => $this->narration,
            'customer' => $this->whenLoaded('customer', function () {
                return [
                    'id' => $this->customer->id,
                    'name' => $this->customer->customer_name,
                    'email' => $this->customer->customer_email,
                ];
            }),
            'virtual_account' => $this->whenLoaded('virtualAccount', function () {
                return new VirtualAccountResource($this->virtualAccount);
            }),
            'processed_at' => $this->processed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
