<x-admin-layout :title="$product->exists ? 'Edit Product' : 'Add Product'" :header="$product->exists ? 'Edit Product: ' . $product->name : 'Add New Product'">
    <div class="space-y-8">
        <form method="POST"
              action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}"
              enctype="multipart/form-data"
              class="space-y-6">
            @csrf
            @if ($product->exists) @method('PUT') @endif

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
                    <h2 class="text-base font-semibold text-slate-900">Part Details & Wholesale Rules</h2>

                    <x-admin.input label="Product Name" name="name" :value="$product->name" required />
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <x-admin.input label="Slug" name="slug" :value="$product->slug" hint="Auto-generated if empty" />
                        <x-admin.input label="Part Code" name="part_code" :value="$product->part_code" required />
                        <x-admin.input label="SKU (Variant-less)" name="sku" :value="$product->sku" hint="Ignored when variants exist" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-admin.select label="Category" name="category_id" :options="$categories" :selected="$product->category_id" placeholder="Select Category" required />
                        <x-admin.select label="Quality Tier" name="quality_tier_id" :options="$tiers" :selected="$product->quality_tier_id" placeholder="Select Tier" required />
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-4">
                        <x-admin.input label="Base Price (INR)" name="price" type="number" step="0.01" min="0" :value="$product->price" required />
                        <x-admin.input label="Stock" name="stock" type="number" min="0" :value="$product->stock" required />
                        <x-admin.input label="Min Order Qty" name="min_order_qty" type="number" min="1" :value="$product->min_order_qty" required />
                        <x-admin.input label="Max Order Qty" name="max_order_qty" type="number" min="1" :value="$product->max_order_qty" />
                        <x-admin.input label="Qty Step" name="qty_step" type="number" min="1" :value="$product->qty_step" />
                    </div>

                    <x-admin.textarea label="Description" name="description" rows="4" :value="$product->description" />

                    <div class="flex flex-wrap gap-6 pt-1">
                        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="has_variants" value="1" @checked(old('has_variants', $product->has_variants)) class="rounded border-slate-300 text-primary focus:ring-primary">
                            Has Variants
                        </label>
                        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active)) class="rounded border-slate-300 text-primary focus:ring-primary">
                            Active on Storefront
                        </label>
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
                    <h2 class="text-base font-semibold text-slate-900">Product Images</h2>
                    <x-admin.input label="Upload Images (JPEG, PNG, WebP)" name="images[]" type="file" multiple accept="image/jpeg,image/png,image/webp" hint="Max 2MB per image, up to 10 images." />

                    @if ($product->exists && $product->images->isNotEmpty())
                        <div class="grid grid-cols-2 gap-3 pt-2">
                            @foreach ($product->images as $img)
                                <div class="border rounded-lg p-2 space-y-2 {{ $img->is_primary ? 'border-primary bg-primary/5' : 'border-slate-200' }}">
                                    <img src="{{ asset('storage/' . $img->path) }}" alt="{{ $img->alt_text }}" class="h-24 w-full object-cover rounded">
                                    <div class="flex items-center justify-between text-xs">
                                        @if ($img->is_primary)
                                            <span class="font-semibold text-primary">Primary</span>
                                        @else
                                            <button type="submit" form="primary-img-{{ $img->id }}" class="text-slate-600 hover:text-primary underline">Set Primary</button>
                                        @endif
                                        <button type="submit" form="delete-img-{{ $img->id }}" class="text-rose-600 hover:underline">Delete</button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
                <h2 class="text-base font-semibold text-slate-900">Compatible Device Models (Strict Pivot)</h2>
                @php
                    $attachedModels = $product->exists
                        ? $product->deviceModels->keyBy('id')
                        : collect();
                    $oldModels = old('device_models');
                @endphp

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 max-h-96 overflow-y-auto pr-1">
                    @foreach ($brands as $brand)
                        <div class="border border-slate-200 rounded-lg p-3 space-y-2">
                            <h3 class="text-sm font-semibold text-slate-800 border-b border-slate-100 pb-1.5">{{ $brand->name }}</h3>
                            @foreach ($brand->deviceModels as $m)
                                @php
                                    $checked = is_array($oldModels)
                                        ? in_array((string) $m->id, array_map('strval', $oldModels), true)
                                        : $attachedModels->has($m->id);
                                    $pivotCode = old("device_part_codes.{$m->id}", $attachedModels->get($m->id)?->pivot?->part_code);
                                @endphp
                                <div class="flex items-center gap-2 text-xs">
                                    <label class="inline-flex items-center gap-1.5 flex-1 min-w-0">
                                        <input type="checkbox" name="device_models[]" value="{{ $m->id }}" @checked($checked) class="rounded border-slate-300 text-primary focus:ring-primary">
                                        <span class="truncate text-slate-700">{{ $m->name }}</span>
                                    </label>
                                    <input type="text" name="device_part_codes[{{ $m->id }}]" value="{{ $pivotCode }}" placeholder="Model code" class="w-24 rounded border-slate-300 text-xs py-1 px-2 focus:border-primary focus:ring-primary">
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="flex items-center gap-3">
                <button type="submit" class="px-6 py-2.5 rounded-lg bg-primary text-white text-sm font-medium hover:opacity-90">Save Product</button>
                <a href="{{ route('admin.products.index') }}" class="px-4 py-2.5 rounded-lg border border-slate-300 text-sm text-slate-700 hover:bg-slate-50">Back to Products</a>
            </div>
        </form>

        @if ($product->exists)
            @foreach ($product->images as $img)
                <form id="primary-img-{{ $img->id }}" method="POST" action="{{ route('admin.products.images.primary', [$product, $img]) }}" class="hidden">
                    @csrf @method('PATCH')
                </form>
                <form id="delete-img-{{ $img->id }}" method="POST" action="{{ route('admin.products.images.destroy', [$product, $img]) }}" class="hidden" onsubmit="return confirm('Delete this image?')">
                    @csrf @method('DELETE')
                </form>
            @endforeach

            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-5">
                <h2 class="text-base font-semibold text-slate-900">Product Variants (SKU / Price / Stock)</h2>

                @if ($product->variants->isNotEmpty())
                    <div class="space-y-3">
                        @foreach ($product->variants as $variant)
                            @php $selectedValueIds = $variant->attributeValues->pluck('id')->all(); @endphp
                            <div class="border border-slate-200 rounded-lg p-4 space-y-3">
                                <form method="POST" action="{{ route('admin.products.variants.update', [$product, $variant]) }}" class="grid grid-cols-1 md:grid-cols-6 gap-3 items-end">
                                    @csrf @method('PUT')
                                    <div class="md:col-span-2">
                                        <label class="block text-xs font-medium text-slate-600 mb-1">Attribute Values ({{ $variant->label }})</label>
                                        <select name="attribute_value_ids[]" multiple required class="w-full rounded-lg border-slate-300 text-xs focus:border-primary focus:ring-primary h-20">
                                            @foreach ($attributes as $attr)
                                                <optgroup label="{{ $attr->name }}">
                                                    @foreach ($attr->values as $val)
                                                        <option value="{{ $val->id }}" @selected(in_array($val->id, $selectedValueIds, true))>{{ $val->value }}</option>
                                                    @endforeach
                                                </optgroup>
                                            @endforeach
                                        </select>
                                    </div>
                                    <x-admin.input label="SKU" name="sku" :value="$variant->sku" required />
                                    <x-admin.input label="Price" name="price" type="number" step="0.01" min="0" :value="$variant->price" required />
                                    <x-admin.input label="Stock" name="stock" type="number" min="0" :value="$variant->stock" required />
                                    <div class="flex flex-col gap-2">
                                        <label class="inline-flex items-center gap-1.5 text-xs text-slate-700">
                                            <input type="checkbox" name="is_active" value="1" @checked($variant->is_active) class="rounded border-slate-300 text-primary">
                                            Active
                                        </label>
                                        <div class="flex gap-2">
                                            <button type="submit" class="px-3 py-1.5 rounded bg-secondary text-white text-xs font-medium">Update</button>
                                            <button type="submit" form="delete-var-{{ $variant->id }}" class="px-3 py-1.5 rounded bg-rose-50 text-rose-700 text-xs font-medium hover:bg-rose-100">Delete</button>
                                        </div>
                                    </div>
                                </form>
                                <form id="delete-var-{{ $variant->id }}" method="POST" action="{{ route('admin.products.variants.destroy', [$product, $variant]) }}" class="hidden" onsubmit="return confirm('Delete this variant?')">
                                    @csrf @method('DELETE')
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.products.variants.store', $product) }}" class="border-t border-slate-200 pt-5 space-y-4">
                    @csrf
                    <h3 class="text-sm font-semibold text-slate-800">Add New Variant</h3>
                    <div class="grid grid-cols-1 md:grid-cols-5 gap-3 items-end">
                        <div class="md:col-span-2">
                            <label class="block text-xs font-medium text-slate-700 mb-1">Attribute Values (Ctrl/Cmd + Click for multi)</label>
                            <select name="attribute_value_ids[]" multiple required class="w-full rounded-lg border-slate-300 text-xs focus:border-primary focus:ring-primary h-24">
                                @foreach ($attributes as $attr)
                                    <optgroup label="{{ $attr->name }}">
                                        @foreach ($attr->values as $val)
                                            <option value="{{ $val->id }}">{{ $attr->name }}: {{ $val->value }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </div>
                        <x-admin.input label="Variant SKU" name="sku" placeholder="e.g. SKU-1001-BLK" required />
                        <x-admin.input label="Price (INR)" name="price" type="number" step="0.01" min="0" :value="$product->price" required />
                        <div class="space-y-2">
                            <x-admin.input label="Stock" name="stock" type="number" min="0" value="10" required />
                            <input type="hidden" name="is_active" value="1">
                            <button type="submit" class="w-full py-2 rounded-lg bg-primary text-white text-xs font-medium hover:opacity-90">+ Add Variant</button>
                        </div>
                    </div>
                </form>
            </div>
        @endif
    </div>
</x-admin-layout>
