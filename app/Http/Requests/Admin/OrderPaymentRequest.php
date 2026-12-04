<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class OrderPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_admin;
    }

    public function rules(): array
    {
        return [
            'payment_status' => ['required', 'in:unpaid,paid'],
            'payment_note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
