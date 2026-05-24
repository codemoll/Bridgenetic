<?php

namespace App\Http\Requests\Merchant;

use Illuminate\Foundation\Http\FormRequest;

class StoreWithdrawalRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $minWithdrawal = (float) \App\Models\SystemSetting::get('min_withdrawal', 1000);
        $maxWithdrawal = (float) \App\Models\SystemSetting::get('max_withdrawal', 10000000);

        return [
            'bank_name' => 'required|string|max:100',
            'account_number' => 'required|string|digits:10',
            'account_name' => 'required|string|max:255',
            'amount' => "required|numeric|min:{$minWithdrawal}|max:{$maxWithdrawal}",
            'bank_code' => 'nullable|string|max:20',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        $minWithdrawal = number_format((float) \App\Models\SystemSetting::get('min_withdrawal', 1000));
        $maxWithdrawal = number_format((float) \App\Models\SystemSetting::get('max_withdrawal', 10000000));
        $fee = number_format((float) \App\Models\SystemSetting::get('withdrawal_fee', 50));

        return [
            'amount.min' => "Minimum withdrawal amount is ₦{$minWithdrawal}",
            'amount.max' => "Maximum withdrawal amount is ₦{$maxWithdrawal}",
            'account_number.digits' => 'Account number must be exactly 10 digits',
        ];
    }
}
