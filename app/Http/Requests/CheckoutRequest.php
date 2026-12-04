<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('gst_number')) {
            $this->merge(['gst_number' => strtoupper(trim((string) $this->input('gst_number')))]);
        }
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'regex:/^[0-9+\-\s]{10,20}$/'],
            'shop_name' => ['required', 'string', 'max:160'],
            'shipping_address' => ['required', 'string', 'max:1000'],
            'gst_number' => ['nullable', 'regex:/^[0-9A-Z]{15}$/'],
            'customer_note' => ['nullable', 'string', 'max:1000'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'gst_number.regex' => 'GST number must be a valid 15-character alphanumeric GSTIN.',
            'customer_phone.regex' => 'Please enter a valid 10 to 20 digit phone number.',
        ];
    }
}
