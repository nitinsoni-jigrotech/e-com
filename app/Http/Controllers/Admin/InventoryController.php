<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InventoryUpdateRequest;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->string('filter')->toString();
        $search = $request->string('q')->trim()->toString();

        $products = Product::query()
            ->with(['qualityTier', 'variants'])
            ->when($search !== '', function ($q) use ($search): void {
                $term = "%{$search}%";
                $q->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('part_code', 'like', $term)
                        ->orWhere('sku', 'like', $term)
                        ->orWhereHas('variants', fn ($v) => $v->where('sku', 'like', $term));
                });
            })
            ->when($filter === 'low', function ($q): void {
                $q->where(function ($sub): void {
                    $sub->where(fn ($s) => $s->where('has_variants', false)->where('stock', '<=', 10))
                        ->orWhereHas('variants', fn ($v) => $v->where('stock', '<=', 10));
                });
            })
            ->when($filter === 'out', function ($q): void {
                $q->where(function ($sub): void {
                    $sub->where(fn ($s) => $s->where('has_variants', false)->where('stock', 0))
                        ->orWhereHas('variants', fn ($v) => $v->where('stock', 0));
                });
            })
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.inventory.index', compact('products', 'filter', 'search'));
    }

    public function update(InventoryUpdateRequest $request, Product $product): RedirectResponse
    {
        $data = $request->validated();

        if (! empty($data['variant_id'])) {
            $variant = ProductVariant::query()
                ->where('product_id', $product->id)
                ->findOrFail($data['variant_id']);

            $variant->update([
                'price' => $data['price'],
                'stock' => $data['stock'],
            ]);

            return back()->with('status', "Updated {$product->name} ({$variant->label}) inventory.");
        }

        $product->update([
            'price' => $data['price'],
            'stock' => $data['stock'],
        ]);

        return back()->with('status', "Updated {$product->name} inventory.");
    }
}
