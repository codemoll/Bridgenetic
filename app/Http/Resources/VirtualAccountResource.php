<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * VirtualAccountResource transforms virtual account data for merchant-facing API responses.
 *
 * Excludes provider-specific fields: provider_reference, provider_name, provider_payload.
 *
 * Exposes only platform-defined fields: id, account_number, account_name, bank_name,
 * status, and timestamps.
 */
class VirtualAccountResource extends JsonResource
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
            'account_number' => $this->account_number,
            'account_name' => $this->account_name,
            'bank_name' => $this->bank_name,
            'status' => $this->status,
            'customer' => $this->whenLoaded('customer', function () {
                return [
                    'id' => $this->customer->id,
                    'name' => $this->customer->customer_name,
                    'email' => $this->customer->customer_email,
                ];
            }),
            'transactions' => TransactionResource::collection($this->whenLoaded('transactions')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
