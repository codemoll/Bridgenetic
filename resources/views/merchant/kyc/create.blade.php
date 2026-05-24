@extends('layouts.merchant')
@section('title', 'KYC Verification')

@section('content')
<div x-data="{ businessType: '{{ $merchant->business_type ?? 'individual' }}' }">

    {{-- Page Header --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-white font-display">KYC Verification</h1>
        <p class="text-sm text-gray-400 mt-1">Submit your identity documents and bank details to activate your account</p>
    </div>

    {{-- Rejection Reason Banner --}}
    @if($merchant->kyc && $merchant->kyc_status === 'rejected' && $merchant->kyc->rejection_reason)
        <div class="mb-6 p-4 rounded-xl bg-red-500/10 border border-red-500/20">
            <div class="flex items-start space-x-3">
                <div class="w-8 h-8 bg-red-500/20 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                    <i class="fas fa-exclamation-circle text-red-400 text-sm"></i>
                </div>
                <div>
                    <h3 class="text-sm font-semibold text-red-400">KYC Submission Rejected</h3>
                    <p class="text-sm text-red-300 mt-1">{{ $merchant->kyc->rejection_reason }}</p>
                    <p class="text-xs text-gray-400 mt-2">Please review the reason above and resubmit your documents.</p>
                </div>
            </div>
        </div>
    @endif

    {{-- KYC Form --}}
    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="mb-6 p-4 rounded-xl bg-red-500/10 border border-red-500/20">
            <div class="flex items-start space-x-3">
                <i class="fas fa-exclamation-circle text-red-400 mt-0.5"></i>
                <div>
                    <h3 class="text-sm font-semibold text-red-400">Please fix the following errors:</h3>
                    <ul class="mt-2 text-sm text-red-300 list-disc list-inside space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('merchant.kyc.store') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf

        {{-- Identity Verification (Always Visible - Required for ALL business types) --}}
        <div class="glass-card rounded-2xl p-6">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-amber-500/20 rounded-lg flex items-center justify-center">
                    <i class="fas fa-id-card text-amber-400"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-white">Identity Verification</h2>
                    <p class="text-xs text-gray-400">Required for virtual account provisioning</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                {{-- First Name --}}
                <div>
                    <label for="first_name" class="block text-sm font-medium text-gray-300 mb-1.5">First Name <span class="text-red-400">*</span></label>
                    <input type="text" name="first_name" id="first_name" value="{{ old('first_name', $merchant->kyc->first_name ?? '') }}"
                           placeholder="Enter your first name"
                           class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.06] rounded-lg text-white text-sm placeholder-gray-500 focus:outline-none focus:border-accent-purple/50 focus:ring-1 focus:ring-accent-purple/50 transition"
                           required>
                    @error('first_name')
                        <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Last Name --}}
                <div>
                    <label for="last_name" class="block text-sm font-medium text-gray-300 mb-1.5">Last Name <span class="text-red-400">*</span></label>
                    <input type="text" name="last_name" id="last_name" value="{{ old('last_name', $merchant->kyc->last_name ?? '') }}"
                           placeholder="Enter your last name"
                           class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.06] rounded-lg text-white text-sm placeholder-gray-500 focus:outline-none focus:border-accent-purple/50 focus:ring-1 focus:ring-accent-purple/50 transition"
                           required>
                    @error('last_name')
                        <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                {{-- BVN --}}
                <div>
                    <label for="bvn" class="block text-sm font-medium text-gray-300 mb-1.5">Bank Verification Number (BVN) <span class="text-red-400">*</span></label>
                    <input type="text" name="bvn" id="bvn" value="{{ old('bvn') }}"
                           placeholder="Enter 11-digit BVN"
                           maxlength="11" inputmode="numeric"
                           class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.06] rounded-lg text-white text-sm placeholder-gray-500 focus:outline-none focus:border-accent-purple/50 focus:ring-1 focus:ring-accent-purple/50 transition"
                           required>
                    <p class="mt-1 text-xs text-gray-500">Must be exactly 11 numeric digits</p>
                    @error('bvn')
                        <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Date of Birth --}}
                <div>
                    <label for="date_of_birth" class="block text-sm font-medium text-gray-300 mb-1.5">Date of Birth <span class="text-red-400">*</span></label>
                    <input type="date" name="date_of_birth" id="date_of_birth" value="{{ old('date_of_birth') }}"
                           class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.06] rounded-lg text-white text-sm placeholder-gray-500 focus:outline-none focus:border-accent-purple/50 focus:ring-1 focus:ring-accent-purple/50 transition"
                           required>
                    <p class="mt-1 text-xs text-gray-500">Required for identity verification</p>
                    @error('date_of_birth')
                        <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>


            </div>
        </div>

        {{-- Business Information (Always Visible - Required for ALL business types) --}}
        <div class="glass-card rounded-2xl p-6">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-blue-500/20 rounded-lg flex items-center justify-center">
                    <i class="fas fa-briefcase text-blue-400"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-white">Business Information</h2>
                    <p class="text-xs text-gray-400">Tell us about your business</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                {{-- Website URL --}}
                <div>
                    <label for="website" class="block text-sm font-medium text-gray-300 mb-1.5">Website URL <span class="text-red-400">*</span></label>
                    <input type="url" name="website" id="website" value="{{ old('website', $merchant->kyc->website ?? $merchant->website ?? '') }}"
                           placeholder="https://yourbusiness.com"
                           class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.06] rounded-lg text-white text-sm placeholder-gray-500 focus:outline-none focus:border-accent-purple/50 focus:ring-1 focus:ring-accent-purple/50 transition"
                           required>
                    @error('website')
                        <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Business Description --}}
                <div class="md:col-span-2">
                    <label for="business_description" class="block text-sm font-medium text-gray-300 mb-1.5">Business Description <span class="text-red-400">*</span></label>
                    <textarea name="business_description" id="business_description" rows="3" required minlength="10"
                              placeholder="Describe what your business does and how you plan to use our payment services..."
                              class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.06] rounded-lg text-white text-sm placeholder-gray-500 focus:outline-none focus:border-accent-purple/50 focus:ring-1 focus:ring-accent-purple/50 transition resize-none">{{ old('business_description', $merchant->kyc->business_description ?? $merchant->business_description ?? '') }}</textarea>
                    <p class="mt-1 text-xs text-gray-500">Minimum 10 characters</p>
                    @error('business_description')
                        <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        {{-- Individual Merchant Fields --}}
        <div x-show="businessType === 'individual'" x-transition>
            <div class="glass-card rounded-2xl p-6">
                <div class="flex items-center space-x-3 mb-6">
                    <div class="w-10 h-10 bg-accent-purple/20 rounded-lg flex items-center justify-center">
                        <i class="fas fa-user-check text-accent-purple"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold text-white">Individual Verification</h2>
                        <p class="text-xs text-gray-400">Provide your personal identity documents</p>
                    </div>
                </div>

                <div class="space-y-4">
                    {{-- NIN --}}
                    <div>
                        <label for="nin" class="block text-sm font-medium text-gray-300 mb-1.5">National Identification Number (NIN)</label>
                        <input type="text" name="nin" id="nin" value="{{ old('nin') }}"
                               placeholder="Enter 11-digit NIN"
                               maxlength="11"
                               class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.06] rounded-lg text-white text-sm placeholder-gray-500 focus:outline-none focus:border-accent-purple/50 focus:ring-1 focus:ring-accent-purple/50 transition">
                        <p class="mt-1 text-xs text-gray-500">Must be exactly 11 numeric digits</p>
                        @error('nin')
                            <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Government-Issued ID --}}
                    <div>
                        <label for="government_id" class="block text-sm font-medium text-gray-300 mb-1.5">Government-Issued ID</label>
                        <input type="file" name="government_id" id="government_id"
                               accept=".jpeg,.jpg,.png,.pdf,.doc,.docx"
                               class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.06] rounded-lg text-white text-sm file:mr-4 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-medium file:bg-accent-purple/20 file:text-accent-purple hover:file:bg-accent-purple/30 transition">
                        <p class="mt-1 text-xs text-gray-500">Accepted formats: JPEG, PNG, PDF, DOC, DOCX. Max size: 5MB</p>
                        @error('government_id')
                            <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Proof of Address --}}
                    <div>
                        <label for="proof_of_address" class="block text-sm font-medium text-gray-300 mb-1.5">Proof of Address</label>
                        <input type="file" name="proof_of_address" id="proof_of_address"
                               accept=".jpeg,.jpg,.png,.pdf,.doc,.docx"
                               class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.06] rounded-lg text-white text-sm file:mr-4 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-medium file:bg-accent-purple/20 file:text-accent-purple hover:file:bg-accent-purple/30 transition">
                        <p class="mt-1 text-xs text-gray-500">Accepted formats: JPEG, PNG, PDF, DOC, DOCX. Max size: 5MB</p>
                        @error('proof_of_address')
                            <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Passport Photo --}}
                    <div>
                        <label for="passport_photo" class="block text-sm font-medium text-gray-300 mb-1.5">Passport Photo</label>
                        <input type="file" name="passport_photo" id="passport_photo"
                               accept=".jpeg,.jpg,.png,.pdf,.doc,.docx"
                               class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.06] rounded-lg text-white text-sm file:mr-4 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-medium file:bg-accent-purple/20 file:text-accent-purple hover:file:bg-accent-purple/30 transition">
                        <p class="mt-1 text-xs text-gray-500">Accepted formats: JPEG, PNG, PDF, DOC, DOCX. Max size: 5MB</p>
                        @error('passport_photo')
                            <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Registered Business Fields --}}
        <div x-show="businessType === 'registered_business'" x-transition>
            <div class="glass-card rounded-2xl p-6">
                <div class="flex items-center space-x-3 mb-6">
                    <div class="w-10 h-10 bg-accent-cyan/20 rounded-lg flex items-center justify-center">
                        <i class="fas fa-building text-accent-cyan"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold text-white">Business Verification</h2>
                        <p class="text-xs text-gray-400">Provide your company registration documents</p>
                    </div>
                </div>

                <div class="space-y-4">
                    {{-- CAC Registration Number --}}
                    <div>
                        <label for="cac_registration_number" class="block text-sm font-medium text-gray-300 mb-1.5">CAC Registration Number</label>
                        <input type="text" name="cac_registration_number" id="cac_registration_number" value="{{ old('cac_registration_number') }}"
                               placeholder="Enter CAC registration number"
                               class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.06] rounded-lg text-white text-sm placeholder-gray-500 focus:outline-none focus:border-accent-purple/50 focus:ring-1 focus:ring-accent-purple/50 transition">
                        <p class="mt-1 text-xs text-gray-500">Alphanumeric CAC number from Corporate Affairs Commission</p>
                        @error('cac_registration_number')
                            <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- CAC Certificate --}}
                    <div>
                        <label for="cac_certificate" class="block text-sm font-medium text-gray-300 mb-1.5">CAC Certificate</label>
                        <input type="file" name="cac_certificate" id="cac_certificate"
                               accept=".jpeg,.jpg,.png,.pdf,.doc,.docx"
                               class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.06] rounded-lg text-white text-sm file:mr-4 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-medium file:bg-accent-cyan/20 file:text-accent-cyan hover:file:bg-accent-cyan/30 transition">
                        <p class="mt-1 text-xs text-gray-500">Accepted formats: JPEG, PNG, PDF, DOC, DOCX. Max size: 5MB</p>
                        @error('cac_certificate')
                            <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Business TIN --}}
                    <div>
                        <label for="business_tin" class="block text-sm font-medium text-gray-300 mb-1.5">Tax Identification Number (TIN)</label>
                        <input type="text" name="business_tin" id="business_tin" value="{{ old('business_tin') }}"
                               placeholder="Enter business TIN"
                               class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.06] rounded-lg text-white text-sm placeholder-gray-500 focus:outline-none focus:border-accent-purple/50 focus:ring-1 focus:ring-accent-purple/50 transition">
                        <p class="mt-1 text-xs text-gray-500">Alphanumeric Tax Identification Number</p>
                        @error('business_tin')
                            <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Director's ID --}}
                    <div>
                        <label for="director_id" class="block text-sm font-medium text-gray-300 mb-1.5">Director's Government-Issued ID</label>
                        <input type="file" name="director_id" id="director_id"
                               accept=".jpeg,.jpg,.png,.pdf,.doc,.docx"
                               class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.06] rounded-lg text-white text-sm file:mr-4 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-medium file:bg-accent-cyan/20 file:text-accent-cyan hover:file:bg-accent-cyan/30 transition">
                        <p class="mt-1 text-xs text-gray-500">Accepted formats: JPEG, PNG, PDF, DOC, DOCX. Max size: 5MB</p>
                        @error('director_id')
                            <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Business Address Proof --}}
                    <div>
                        <label for="business_address_proof" class="block text-sm font-medium text-gray-300 mb-1.5">Proof of Business Address</label>
                        <input type="file" name="business_address_proof" id="business_address_proof"
                               accept=".jpeg,.jpg,.png,.pdf,.doc,.docx"
                               class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.06] rounded-lg text-white text-sm file:mr-4 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-medium file:bg-accent-cyan/20 file:text-accent-cyan hover:file:bg-accent-cyan/30 transition">
                        <p class="mt-1 text-xs text-gray-500">Accepted formats: JPEG, PNG, PDF, DOC, DOCX. Max size: 5MB</p>
                        @error('business_address_proof')
                            <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Utility Bill --}}
                    <div>
                        <label for="utility_bill" class="block text-sm font-medium text-gray-300 mb-1.5">Utility Bill</label>
                        <input type="file" name="utility_bill" id="utility_bill"
                               accept=".jpeg,.jpg,.png,.pdf,.doc,.docx"
                               class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.06] rounded-lg text-white text-sm file:mr-4 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-medium file:bg-accent-cyan/20 file:text-accent-cyan hover:file:bg-accent-cyan/30 transition">
                        <p class="mt-1 text-xs text-gray-500">Accepted formats: JPEG, PNG, PDF, DOC, DOCX. Max size: 5MB</p>
                        @error('utility_bill')
                            <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Settlement Bank Account (Always Shown) --}}
        <div class="glass-card rounded-2xl p-6" x-data="{
            banks: [],
            bankSearch: '{{ old('bank_name', '') }}',
            selectedBank: '{{ old('bank_name', '') }}',
            selectedBankCode: '',
            showBankDropdown: false,
            loadingBanks: true,
            accountNumber: '{{ old('bank_account_number', '') }}',
            accountName: '{{ old('bank_account_name', '') }}',
            verifyingAccount: false,
            accountVerified: {{ old('bank_account_name') ? 'true' : 'false' }},
            accountError: '',
            get filteredBanks() {
                if (!this.bankSearch) return this.banks;
                const search = this.bankSearch.toLowerCase();
                return this.banks.filter(b => b.name.toLowerCase().includes(search));
            },
            selectBank(bank) {
                this.selectedBank = bank.name;
                this.selectedBankCode = bank.code;
                this.bankSearch = bank.name;
                this.showBankDropdown = false;
                if (this.accountNumber.length === 10) {
                    this.verifyAccount();
                }
            },
            onAccountNumberInput() {
                this.accountNumber = this.accountNumber.replace(/\D/g, '').slice(0, 10);
                this.accountName = '';
                this.accountVerified = false;
                this.accountError = '';
                if (this.accountNumber.length === 10 && this.selectedBankCode) {
                    this.verifyAccount();
                }
            },
            async verifyAccount() {
                if (!this.selectedBankCode || this.accountNumber.length !== 10) {
                    this.accountError = 'Please select a bank and enter a 10-digit account number.';
                    return;
                }
                this.verifyingAccount = true;
                this.accountError = '';
                this.accountName = '';
                this.accountVerified = false;
                try {
                    const response = await fetch('/merchant/verify-bank-account?account_number=' + this.accountNumber + '&bank_code=' + this.selectedBankCode, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=&quot;csrf-token&quot;]').content
                        }
                    });
                    const data = await response.json();
                    if (response.ok && data.success) {
                        this.accountName = data.account_name;
                        this.accountVerified = true;
                    } else {
                        this.accountError = data.message || 'Could not verify account. Please check the details.';
                    }
                } catch (e) {
                    this.accountError = 'Verification failed. Please try again.';
                } finally {
                    this.verifyingAccount = false;
                }
            },
            async fetchBanks() {
                try {
                    const response = await fetch('{{ route("merchant.banks") }}', {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    });
                    const data = await response.json();
                    if (data.success && data.data) {
                        this.banks = data.data.map(b => ({
                            name: b.bank_name,
                            code: b.bank_code
                        })).sort((a, b) => a.name.localeCompare(b.name));
                    }
                } catch (e) {
                    this.banks = [
                        {name: 'Access Bank', code: '044'}, {name: 'Citibank Nigeria', code: '023'},
                        {name: 'Ecobank Nigeria', code: '050'}, {name: 'Fidelity Bank', code: '070'},
                        {name: 'First Bank of Nigeria', code: '011'}, {name: 'First City Monument Bank', code: '214'},
                        {name: 'Guaranty Trust Bank', code: '058'}, {name: 'Heritage Bank', code: '030'},
                        {name: 'Keystone Bank', code: '082'}, {name: 'Kuda Bank', code: '50211'},
                        {name: 'Moniepoint MFB', code: '50515'}, {name: 'Opay', code: '999992'},
                        {name: 'Palmpay', code: '999991'}, {name: 'Polaris Bank', code: '076'},
                        {name: 'Stanbic IBTC Bank', code: '221'}, {name: 'Sterling Bank', code: '232'},
                        {name: 'Union Bank of Nigeria', code: '032'}, {name: 'United Bank for Africa', code: '033'},
                        {name: 'Unity Bank', code: '215'}, {name: 'Wema Bank', code: '035'},
                        {name: 'Zenith Bank', code: '057'}
                    ];
                } finally {
                    this.loadingBanks = false;
                    if (this.selectedBank) {
                        this.bankSearch = this.selectedBank;
                        const found = this.banks.find(b => b.name === this.selectedBank);
                        if (found) this.selectedBankCode = found.code;
                    }
                }
            },
            init() { this.fetchBanks(); }
        }">
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-10 h-10 bg-green-500/20 rounded-lg flex items-center justify-center">
                    <i class="fas fa-university text-green-400"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-white">Settlement Bank Account</h2>
                    <p class="text-xs text-gray-400">Provide your bank details for payment settlements</p>
                </div>
            </div>

            <div class="space-y-4">
                {{-- Bank Name (Searchable Dropdown) --}}
                <div class="relative" @click.outside="showBankDropdown = false">
                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Bank Name</label>
                    <input type="hidden" name="bank_name" :value="selectedBank">
                    <div class="relative">
                        <input type="text" x-model="bankSearch"
                               @focus="showBankDropdown = true"
                               @input="showBankDropdown = true; selectedBank = ''; selectedBankCode = ''"
                               autocomplete="off"
                               :placeholder="loadingBanks ? 'Loading banks...' : 'Search for your bank...'"
                               class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.06] rounded-lg text-white text-sm placeholder-gray-500 focus:outline-none focus:border-accent-purple/50 focus:ring-1 focus:ring-accent-purple/50 transition">
                        <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                            <i class="fas fa-chevron-down text-gray-500 text-xs transition-transform" :class="{ 'rotate-180': showBankDropdown }"></i>
                        </div>
                    </div>
                    {{-- Dropdown --}}
                    <div x-show="showBankDropdown && !loadingBanks" x-transition x-cloak
                         class="absolute z-50 mt-1 w-full max-h-48 overflow-y-auto bg-[#0f1629] border border-white/[0.08] rounded-xl shadow-2xl scrollbar-thin">
                        <template x-if="filteredBanks.length === 0">
                            <div class="px-4 py-3 text-sm text-gray-500 text-center">No banks found</div>
                        </template>
                        <template x-for="bank in filteredBanks" :key="bank.name">
                            <button type="button" @click="selectBank(bank)"
                                    class="w-full text-left px-4 py-2.5 text-sm text-gray-300 hover:bg-white/[0.05] hover:text-white transition flex items-center gap-2">
                                <i class="fas fa-university text-gray-600 text-xs"></i>
                                <span x-text="bank.name"></span>
                            </button>
                        </template>
                    </div>
                    @error('bank_name')
                        <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Account Number --}}
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Account Number</label>
                    <div class="relative">
                        <input type="text" name="bank_account_number"
                               x-model="accountNumber"
                               @input="onAccountNumberInput()"
                               maxlength="10" inputmode="numeric"
                               placeholder="Enter 10-digit account number"
                               class="w-full px-4 py-2.5 bg-white/[0.03] border border-white/[0.06] rounded-lg text-white text-sm placeholder-gray-500 focus:outline-none focus:border-accent-purple/50 focus:ring-1 focus:ring-accent-purple/50 transition"
                               :class="{ 'border-green-500/50': accountVerified, 'border-red-500/50': accountError }">
                        <div class="absolute inset-y-0 right-0 flex items-center pr-3">
                            <template x-if="verifyingAccount">
                                <div class="animate-spin w-4 h-4 border-2 border-purple-500 border-t-transparent rounded-full"></div>
                            </template>
                            <template x-if="accountVerified && !verifyingAccount">
                                <i class="fas fa-check-circle text-green-400"></i>
                            </template>
                            <template x-if="accountError && !verifyingAccount">
                                <i class="fas fa-times-circle text-red-400"></i>
                            </template>
                        </div>
                    </div>
                    <p class="mt-1 text-xs text-gray-500">Must be exactly 10 numeric digits</p>
                    @error('bank_account_number')
                        <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Account Name (Read-only, auto-verified) --}}
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1.5">Account Name</label>
                    <input type="hidden" name="bank_account_name" :value="accountName">
                    <div class="relative">
                        <input type="text" :value="accountName" readonly
                               :placeholder="verifyingAccount ? 'Verifying...' : (accountError ? 'Verification failed' : 'Auto-filled after verification')"
                               class="w-full px-4 py-2.5 bg-white/[0.02] border border-white/[0.04] rounded-lg text-sm placeholder-gray-600 focus:outline-none cursor-not-allowed transition"
                               :class="accountVerified ? 'text-green-400 border-green-500/30 bg-green-500/[0.03]' : 'text-gray-500'">
                        <div x-show="accountVerified" class="absolute inset-y-0 right-0 flex items-center pr-3">
                            <span class="text-[10px] font-medium text-green-400 bg-green-500/10 px-2 py-0.5 rounded-full">Verified</span>
                        </div>
                    </div>
                    <p x-show="accountError" x-cloak class="mt-1 text-xs text-red-400" x-text="accountError"></p>
                    <p x-show="!accountError && !accountVerified && !verifyingAccount" x-cloak class="mt-1 text-xs text-gray-500">
                        <i class="fas fa-info-circle mr-1"></i> Select a bank and enter account number to auto-verify
                    </p>
                    @error('bank_account_name')
                        <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        {{-- Submit Button --}}
        <div class="flex items-center justify-between">
            <a href="{{ route('merchant.dashboard') }}"
               class="px-6 py-2.5 min-h-[44px] border border-white/10 text-gray-300 text-sm font-medium rounded-lg hover:bg-white/5 transition inline-flex items-center">
                <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
            </a>
            <button type="submit"
                    class="px-8 py-2.5 min-h-[44px] bg-gradient-to-r from-accent-purple to-accent-indigo hover:opacity-90 text-white text-sm font-medium rounded-lg transition">
                <i class="fas fa-paper-plane mr-2"></i> Submit KYC Documents
            </button>
        </div>
    </form>
</div>
@endsection
