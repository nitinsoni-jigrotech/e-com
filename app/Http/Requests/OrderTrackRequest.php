<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OrderTrackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('order_number')) {
            $this->merge(['order_number' => strtoupper(trim((string) $this->input('order_number')))]);
        }
    }

    public function rules(): array
    {
        return [
            'order_number' => ['required', 'string', 'max:50'],
            'phone' => ['required', 'regex:/^[0-9+\-\s]{10,20}$/'],
        ];
    }
}
