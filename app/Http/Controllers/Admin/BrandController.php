<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BrandRequest;
use App\Models\Brand;
use App\Services\CacheService;
use App\Services\ImageUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BrandController extends Controller
{
    public function __construct(
        private readonly ImageUploadService $images,
        private readonly CacheService $cache,
    ) {}

    public function index(): View
    {
        $brands = Brand::query()
            ->withCount('deviceModels')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20);

        return view('admin.brands.index', compact('brands'));
    }

    public function create(): View
    {
        return view('admin.brands.form', ['brand' => new Brand(['is_active' => true, 'sort_order' => 0])]);
    }

    public function store(BrandRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = filled($data['slug'] ?? null) ? Str::slug($data['slug']) : Str::slug($data['name']);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('logo')) {
            $data['logo_path'] = $this->images->store($request->file('logo'), 'brands');
        }
        unset($data['logo']);

        Brand::create($data);
        $this->cache->forgetTaxonomy();

        return redirect()->route('admin.brands.index')->with('status', 'Brand created successfully.');
    }

    public function edit(Brand $brand): View
    {
        return view('admin.brands.form', compact('brand'));
    }

    public function update(BrandRequest $request, Brand $brand): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = filled($data['slug'] ?? null) ? Str::slug($data['slug']) : Str::slug($data['name']);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('logo')) {
            $this->images->delete($brand->logo_path);
            $data['logo_path'] = $this->images->store($request->file('logo'), 'brands');
        }
        unset($data['logo']);

        $brand->update($data);
        $this->cache->forgetTaxonomy();

        return redirect()->route('admin.brands.index')->with('status', 'Brand updated successfully.');
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        if ($brand->deviceModels()->exists()) {
            return back()->with('error', 'Cannot delete brand with existing device models. Delete or reassign models first.');
        }

        $this->images->delete($brand->logo_path);
        $brand->delete();
        $this->cache->forgetTaxonomy();

        return redirect()->route('admin.brands.index')->with('status', 'Brand deleted.');
    }
}
