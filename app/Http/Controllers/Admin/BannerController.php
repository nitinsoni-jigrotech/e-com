<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BannerRequest;
use App\Models\Banner;
use App\Services\CacheService;
use App\Services\ImageUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BannerController extends Controller
{
    public function __construct(
        private readonly ImageUploadService $images,
        private readonly CacheService $cache,
    ) {}

    public function index(): View
    {
        $banners = Banner::query()->orderBy('sort_order')->latest()->paginate(20);

        return view('admin.banners.index', compact('banners'));
    }

    public function create(): View
    {
        return view('admin.banners.form', ['banner' => new Banner(['is_active' => true, 'sort_order' => 0])]);
    }

    public function store(BannerRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['image_path'] = $this->images->store($request->file('image'), 'banners');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');
        unset($data['image']);

        Banner::create($data);
        $this->cache->forgetTaxonomy();

        return redirect()->route('admin.banners.index')->with('status', 'Banner created.');
    }

    public function edit(Banner $banner): View
    {
        return view('admin.banners.form', compact('banner'));
    }

    public function update(BannerRequest $request, Banner $banner): RedirectResponse
    {
        $data = $request->validated();
        if ($request->hasFile('image')) {
            $this->images->delete($banner->image_path);
            $data['image_path'] = $this->images->store($request->file('image'), 'banners');
        }
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');
        unset($data['image']);

        $banner->update($data);
        $this->cache->forgetTaxonomy();

        return redirect()->route('admin.banners.index')->with('status', 'Banner updated.');
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        $this->images->delete($banner->image_path);
        $banner->delete();
        $this->cache->forgetTaxonomy();

        return redirect()->route('admin.banners.index')->with('status', 'Banner deleted.');
    }
}
