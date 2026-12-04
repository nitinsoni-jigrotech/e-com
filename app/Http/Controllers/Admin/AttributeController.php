<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AttributeRequest;
use App\Http\Requests\Admin\AttributeValueRequest;
use App\Models\Attribute;
use App\Models\AttributeValue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AttributeController extends Controller
{
    public function index(): View
    {
        $attributes = Attribute::query()
            ->with(['values' => fn ($q) => $q->withCount('variants')])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.attributes.index', compact('attributes'));
    }

    public function store(AttributeRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = filled($data['slug'] ?? null) ? Str::slug($data['slug']) : Str::slug($data['name']);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        Attribute::create($data);

        return redirect()->route('admin.attributes.index')->with('status', 'Attribute created.');
    }

    public function update(AttributeRequest $request, Attribute $attribute): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = filled($data['slug'] ?? null) ? Str::slug($data['slug']) : Str::slug($data['name']);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        $attribute->update($data);

        return redirect()->route('admin.attributes.index')->with('status', 'Attribute updated.');
    }

    public function destroy(Attribute $attribute): RedirectResponse
    {
        $inUse = $attribute->values()->whereHas('variants')->exists();
        if ($inUse) {
            return back()->with('error', 'Cannot delete attribute whose values are used by product variants.');
        }

        $attribute->delete();

        return redirect()->route('admin.attributes.index')->with('status', 'Attribute deleted.');
    }

    public function storeValue(AttributeValueRequest $request, Attribute $attribute): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = filled($data['slug'] ?? null) ? Str::slug($data['slug']) : Str::slug($data['value']);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        $attribute->values()->create($data);

        return redirect()->route('admin.attributes.index')->with('status', 'Attribute value added.');
    }

    public function destroyValue(AttributeValue $attributeValue): RedirectResponse
    {
        if ($attributeValue->variants()->exists()) {
            return back()->with('error', 'Cannot delete value assigned to existing product variants.');
        }

        $attributeValue->delete();

        return redirect()->route('admin.attributes.index')->with('status', 'Attribute value deleted.');
    }
}
