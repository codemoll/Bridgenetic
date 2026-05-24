<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class MerchantKyc extends Model
{
    protected $table = 'merchant_kyc';

    protected $fillable = [
        'merchant_id', 'first_name', 'last_name', 'business_type', 'registration_number',
        'document_type', 'document_path', 'address', 'city', 'state',
        'rejection_reason', 'submitted_at', 'reviewed_at',
        'bvn', 'date_of_birth', 'nin', 'government_id_path', 'proof_of_address_path',
        'passport_photo_path', 'cac_registration_number', 'cac_certificate_path',
        'business_tin', 'director_id_path', 'business_address_proof_path',
        'utility_bill_path', 'bank_name', 'bank_account_number', 'bank_account_name',
        'website', 'business_description',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'date_of_birth' => 'date',
        ];
    }

    protected function bvn(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? decrypt($value) : null,
            set: fn ($value) => $value ? encrypt($value) : null,
        );
    }

    protected function nin(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? decrypt($value) : null,
            set: fn ($value) => $value ? encrypt($value) : null,
        );
    }

    public function merchant() { return $this->belongsTo(Merchant::class); }
}
