<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DeviceModelRequest;
use App\Models\Brand;
use App\Models\DeviceModel;
use App\Services\CacheService;
use App\Services\ImageUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DeviceModelController extends Controller
{
    public function __construct(
        private readonly ImageUploadService $images,
        private readonly CacheService $cache,
    ) {}

    public function index(Request $request): View
    {
        $brands = Brand::query()->orderBy('name')->pluck('name', 'id');

        $models = DeviceModel::query()
            ->with('brand')
            ->withCount('products')
            ->when($request->filled('brand_id'), fn ($q) => $q->where('brand_id', $request->integer('brand_id')))
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%' . $request->string('q')->trim() . '%'))
            ->orderBy('brand_id')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.models.index', compact('models', 'brands'));
    }

    public function create(): View
    {
        $brands = Brand::query()->orderBy('name')->pluck('name', 'id');

        return view('admin.models.form', [
            'model' => new DeviceModel(['is_active' => true, 'is_popular' => false, 'sort_order' => 0]),
            'brands' => $brands,
        ]);
    }

    public function store(DeviceModelRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = filled($data['slug'] ?? null) ? Str::slug($data['slug']) : Str::slug($data['name']);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_popular'] = $request->boolean('is_popular');
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('image')) {
            $data['image_path'] = $this->images->store($request->file('image'), 'models');
        }
        unset($data['image']);

        DeviceModel::create($data);
        $this->cache->forgetTaxonomy();

        return redirect()->route('admin.models.index')->with('status', 'Device model created successfully.');
    }

    public function edit(DeviceModel $model): View
    {
        $brands = Brand::query()->orderBy('name')->pluck('name', 'id');

        return view('admin.models.form', compact('model', 'brands'));
    }

    public function update(DeviceModelRequest $request, DeviceModel $model): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = filled($data['slug'] ?? null) ? Str::slug($data['slug']) : Str::slug($data['name']);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_popular'] = $request->boolean('is_popular');
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('image')) {
            $this->images->delete($model->image_path);
            $data['image_path'] = $this->images->store($request->file('image'), 'models');
        }
        unset($data['image']);

        $model->update($data);
        $this->cache->forgetTaxonomy();

        return redirect()->route('admin.models.index')->with('status', 'Device model updated successfully.');
    }

    public function destroy(DeviceModel $model): RedirectResponse
    {
        $this->images->delete($model->image_path);
        $model->delete();
        $this->cache->forgetTaxonomy();

        return redirect()->route('admin.models.index')->with('status', 'Device model deleted.');
    }
}
