<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_admin;
    }

    public function rules(): array
    {
        $productId = $this->route('product')?->id;

        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'quality_tier_id' => ['required', 'integer', 'exists:quality_tiers,id'],
            'name' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:220', Rule::unique('products', 'slug')->ignore($productId)],
            'part_code' => ['required', 'string', 'max:100'],
            'sku' => ['nullable', 'string', 'max:100', Rule::unique('products', 'sku')->ignore($productId)],
            'description' => ['nullable', 'string', 'max:10000'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999.99'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'min_order_qty' => ['required', 'integer', 'min:1', 'max:100000'],
            'max_order_qty' => ['nullable', 'integer', 'gte:min_order_qty', 'max:1000000'],
            'qty_step' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'has_variants' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'images' => ['nullable', 'array', 'max:10'],
            'images.*' => ['image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
            'device_models' => ['nullable', 'array'],
            'device_models.*' => ['integer', 'exists:device_models,id'],
            'device_part_codes' => ['nullable', 'array'],
            'device_part_codes.*' => ['nullable', 'string', 'max:100'],
        ];
    }
}
