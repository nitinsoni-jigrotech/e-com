<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QualityTierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_admin;
    }

    public function rules(): array
    {
        $tierId = $this->route('quality_tier')?->id;

        return [
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:120', Rule::unique('quality_tiers', 'slug')->ignore($tierId)],
            'badge_label' => ['required', 'string', 'max:60'],
            'badge_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'warranty_text' => ['required', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
