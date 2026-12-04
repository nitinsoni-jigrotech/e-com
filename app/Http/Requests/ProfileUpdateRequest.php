<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->filled('gst_number')) {
            $this->merge(['gst_number' => strtoupper(trim((string) $this->input('gst_number')))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            'phone' => ['nullable', 'regex:/^[0-9+\-\s]{10,20}$/'],
            'shop_name' => ['nullable', 'string', 'max:160'],
            'gst_number' => ['nullable', 'regex:/^[0-9A-Z]{15}$/'],
            'default_address' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
