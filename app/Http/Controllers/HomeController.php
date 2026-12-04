<?php

namespace App\Http\Controllers;

use App\Services\CacheService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(CacheService $cache): View
    {
        $brands = $cache->activeBrandsWithModels();
        $popularModels = $cache->popularModels();
        $banners = $cache->activeBanners();
        $qualityTiers = $cache->qualityTiers();

        $brandModelsMap = $brands->mapWithKeys(fn ($brand) => [
            $brand->slug => [
                'name' => $brand->name,
                'models' => $brand->deviceModels->map(fn ($model) => [
                    'slug' => $model->slug,
                    'name' => $model->name,
                    'url' => route('models.show', [$brand, $model]),
                ])->values()->all(),
            ],
        ])->all();

        return view('storefront.home', compact(
            'brands',
            'popularModels',
            'banners',
            'qualityTiers',
            'brandModelsMap',
        ));
    }
}
