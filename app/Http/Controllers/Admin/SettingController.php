<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingRequest;
use App\Models\Setting;
use App\Services\CacheService;
use App\Services\ImageUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(
        private readonly CacheService $cache,
        private readonly ImageUploadService $images,
    ) {}

    public function edit(): View
    {
        $settings = $this->cache->settings();
        $socials = json_decode((string) ($settings['social_links'] ?? '{}'), true);
        if (! is_array($socials)) {
            $socials = [];
        }

        return view('admin.settings.edit', compact('settings', 'socials'));
    }

    public function update(SettingRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $current = $this->cache->settings();

        $scalarMap = [
            'site_name' => 'string',
            'primary_color' => 'color',
            'secondary_color' => 'color',
            'accent_color' => 'color',
            'whatsapp_order_number' => 'string',
            'contact_email' => 'string',
            'contact_phone' => 'string',
            'contact_address' => 'text',
            'footer_text' => 'text',
        ];

        foreach ($scalarMap as $key => $type) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $data[$key] ?? '', 'type' => $type]
            );
        }

        if ($request->hasFile('site_logo')) {
            $this->images->delete($current['site_logo'] ?? null);
            $logoPath = $this->images->store($request->file('site_logo'), 'branding');
            Setting::updateOrCreate(['key' => 'site_logo'], ['value' => $logoPath, 'type' => 'image']);
        }

        if ($request->hasFile('site_favicon')) {
            $this->images->delete($current['site_favicon'] ?? null);
            $faviconPath = $this->images->store($request->file('site_favicon'), 'branding', allowIco: true);
            Setting::updateOrCreate(['key' => 'site_favicon'], ['value' => $faviconPath, 'type' => 'image']);
        }

        $socials = array_filter([
            'instagram' => $data['social_instagram'] ?? null,
            'facebook' => $data['social_facebook'] ?? null,
            'youtube' => $data['social_youtube'] ?? null,
        ]);

        Setting::updateOrCreate(
            ['key' => 'social_links'],
            ['value' => json_encode($socials, JSON_THROW_ON_ERROR), 'type' => 'json']
        );

        $this->cache->forgetSettings();

        return back()->with('status', 'Site settings updated and theme cache refreshed.');
    }
}
