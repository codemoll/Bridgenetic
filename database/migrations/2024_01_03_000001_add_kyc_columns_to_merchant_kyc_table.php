<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('merchant_kyc', function (Blueprint $table) {
            $table->text('bvn')->nullable()->after('state');
            $table->text('nin')->nullable()->after('bvn');
            $table->string('government_id_path')->nullable()->after('nin');
            $table->string('proof_of_address_path')->nullable()->after('government_id_path');
            $table->string('passport_photo_path')->nullable()->after('proof_of_address_path');
            $table->string('cac_registration_number')->nullable()->after('passport_photo_path');
            $table->string('cac_certificate_path')->nullable()->after('cac_registration_number');
            $table->string('business_tin')->nullable()->after('cac_certificate_path');
            $table->string('director_id_path')->nullable()->after('business_tin');
            $table->string('business_address_proof_path')->nullable()->after('director_id_path');
            $table->string('utility_bill_path')->nullable()->after('business_address_proof_path');
            $table->string('bank_name')->nullable()->after('utility_bill_path');
            $table->string('bank_account_number')->nullable()->after('bank_name');
            $table->string('bank_account_name')->nullable()->after('bank_account_number');
        });
    }

    public function down(): void
    {
        Schema::table('merchant_kyc', function (Blueprint $table) {
            $table->dropColumn([
                'bvn',
                'nin',
                'government_id_path',
                'proof_of_address_path',
                'passport_photo_path',
                'cac_registration_number',
                'cac_certificate_path',
                'business_tin',
                'director_id_path',
                'business_address_proof_path',
                'utility_bill_path',
                'bank_name',
                'bank_account_number',
                'bank_account_name',
            ]);
        });
    }
};
