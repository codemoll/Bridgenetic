<?php

namespace App\Http\Requests\Merchant;

use Illuminate\Foundation\Http\FormRequest;

class GenerateApiKeyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => 'required|in:test,live',
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => 'Key type is required',
            'type.in' => 'Key type must be either test or live',
        ];
    }
}
