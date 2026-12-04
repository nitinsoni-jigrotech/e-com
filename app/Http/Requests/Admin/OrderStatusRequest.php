<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class OrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_admin;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'in:pending,confirmed,dispatched,delivered,cancelled'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
