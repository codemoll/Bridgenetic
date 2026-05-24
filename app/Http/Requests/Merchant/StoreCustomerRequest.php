<?php

namespace App\Http\Requests\Merchant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerRequest extends FormRequest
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
        $merchantId = auth()->guard('merchant')->id();

        return [
            'customer_name' => 'required|string|max:255',
            'customer_email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('customers', 'customer_email')->where(function ($query) use ($merchantId) {
                    return $query->where('merchant_id', $merchantId);
                }),
            ],
            'customer_phone' => 'required|string|max:20',
            'date_of_birth' => 'required|date|before:today',
            'address' => 'required|string|max:500',
            'city' => 'required|string|max:100',
            'country' => 'nullable|string|max:100',
            'external_customer_id' => 'nullable|string|max:100',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'customer_email.unique' => 'This email is already in use by another customer',
        ];
    }
}
