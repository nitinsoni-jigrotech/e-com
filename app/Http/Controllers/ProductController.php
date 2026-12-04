<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function show(Product $product): View
    {
        if (! $product->is_active) {
            abort(404);
        }

        $product->load([
            'images',
            'qualityTier',
            'category.parent',
            'deviceModels' => fn ($q) => $q->where('is_active', true)->with('brand:id,name,slug'),
            'variants' => fn ($q) => $q->where('is_active', true)->with('attributeValues.attribute'),
        ]);

        $variantPayload = $product->variants->map(fn ($variant) => [
            'id' => $variant->id,
            'sku' => $variant->sku,
            'label' => $variant->label,
            'price' => (float) $variant->price,
            'stock' => (int) $variant->stock,
            'value_ids' => $variant->attributeValues->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
        ])->values()->all();

        $attributeGroups = [];
        foreach ($product->variants as $variant) {
            foreach ($variant->attributeValues as $attrVal) {
                $attr = $attrVal->attribute;
                if (! $attr) {
                    continue;
                }
                if (! isset($attributeGroups[$attr->id])) {
                    $attributeGroups[$attr->id] = [
                        'id' => $attr->id,
                        'name' => $attr->name,
                        'sort_order' => $attr->sort_order,
                        'values' => [],
                    ];
                }
                $attributeGroups[$attr->id]['values'][$attrVal->id] = [
                    'id' => $attrVal->id,
                    'value' => $attrVal->value,
                    'sort_order' => $attrVal->sort_order,
                ];
            }
        }

        usort($attributeGroups, fn ($a, $b) => $a['sort_order'] <=> $b['sort_order']);
        foreach ($attributeGroups as &$group) {
            $vals = array_values($group['values']);
            usort($vals, fn ($a, $b) => $a['sort_order'] <=> $b['sort_order']);
            $group['values'] = $vals;
        }
        unset($group);

        return view('storefront.products.show', compact(
            'product',
            'attributeGroups',
            'variantPayload',
        ));
    }
}
