<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\QualityTierRequest;
use App\Models\QualityTier;
use App\Services\CacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class QualityTierController extends Controller
{
    public function __construct(private readonly CacheService $cache) {}

    public function index(): View
    {
        $tiers = QualityTier::query()
            ->withCount('products')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.quality-tiers.index', compact('tiers'));
    }

    public function create(): View
    {
        return view('admin.quality-tiers.form', [
            'tier' => new QualityTier(['is_active' => true, 'sort_order' => 0, 'badge_color' => '#0F4C81']),
        ]);
    }

    public function store(QualityTierRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = filled($data['slug'] ?? null) ? Str::slug($data['slug']) : Str::slug($data['name']);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');

        QualityTier::create($data);
        $this->cache->forgetTaxonomy();

        return redirect()->route('admin.quality-tiers.index')->with('status', 'Quality tier created successfully.');
    }

    public function edit(QualityTier $qualityTier): View
    {
        return view('admin.quality-tiers.form', ['tier' => $qualityTier]);
    }

    public function update(QualityTierRequest $request, QualityTier $qualityTier): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = filled($data['slug'] ?? null) ? Str::slug($data['slug']) : Str::slug($data['name']);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');

        $qualityTier->update($data);
        $this->cache->forgetTaxonomy();

        return redirect()->route('admin.quality-tiers.index')->with('status', 'Quality tier updated successfully.');
    }

    public function destroy(QualityTier $qualityTier): RedirectResponse
    {
        if ($qualityTier->products()->exists()) {
            return back()->with('error', 'Cannot delete quality tier while products are assigned to it.');
        }

        $qualityTier->delete();
        $this->cache->forgetTaxonomy();

        return redirect()->route('admin.quality-tiers.index')->with('status', 'Quality tier deleted.');
    }
}
