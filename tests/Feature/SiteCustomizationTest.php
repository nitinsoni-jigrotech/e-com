<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Coupon;
use App\Models\Page;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiteCustomizationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_settings_update_clears_cache_and_updates_storefront_css_variables_and_logo(): void
    {
        Storage::fake('public');
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $settingsService = app(SettingsService::class);
        $settingsService->all(); // warm cache

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'site_name' => 'Apex Parts Wholesale',
            'primary_color' => '#FF3366',
            'secondary_color' => '#112233',
            'accent_color' => '#00AA88',
            'whatsapp_order_number' => '919900112233',
            'contact_email' => 'desk@apexparts.test',
            'contact_phone' => '+91 99001 12233',
            'contact_address' => 'Karol Bagh, New Delhi',
            'footer_text' => 'Trusted B2B Parts Partner',
            'social_instagram' => 'https://instagram.com/apexparts',
            'site_logo' => UploadedFile::fake()->createWithContent('logo.png', $pngBytes),
            'site_favicon' => UploadedFile::fake()->createWithContent('fav.png', $pngBytes),
        ])->assertRedirect();

        $fresh = $settingsService->all();
        $this->assertSame('Apex Parts Wholesale', $fresh['site_name']);
        $this->assertSame('#FF3366', $fresh['primary_color']);
        $this->assertNotEmpty($fresh['site_logo']);

        $this->get('/page/privacy-policy')
            ->assertOk()
            ->assertSee('Apex Parts Wholesale')
            ->assertSee('--color-primary: 255 51 102', false)
            ->assertSee('--color-secondary: 17 34 51', false)
            ->assertSee('--color-accent: 0 170 136', false)
            ->assertSee('Trusted B2B Parts Partner')
            ->assertSee('/page/terms');
    }

    public function test_coupons_and_banners_crud_work_end_to_end(): void
    {
        Storage::fake('public');
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

        $this->actingAs($admin)->post(route('admin.coupons.store'), [
            'code' => 'oled10',
            'type' => 'percent',
            'value' => 10,
            'min_order_amount' => 2000,
            'max_discount' => 1000,
            'usage_limit' => 50,
            'is_active' => 1,
        ])->assertRedirect(route('admin.coupons.index'));

        $coupon = Coupon::where('code', 'OLED10')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.coupons.update', $coupon), [
            'code' => 'OLED15',
            'type' => 'percent',
            'value' => 15,
            'min_order_amount' => 2500,
            'max_discount' => 1200,
            'usage_limit' => 60,
            'is_active' => 1,
        ])->assertRedirect(route('admin.coupons.index'));
        $this->assertDatabaseHas('coupons', ['id' => $coupon->id, 'code' => 'OLED15']);

        $this->actingAs($admin)->delete(route('admin.coupons.destroy', $coupon))
            ->assertRedirect(route('admin.coupons.index'));

        $this->actingAs($admin)->post(route('admin.banners.store'), [
            'title' => 'Festive OLED Sale',
            'subtitle' => 'Bulk discounts on Apple & Samsung',
            'image' => UploadedFile::fake()->createWithContent('banner.png', $pngBytes),
            'link_url' => '/brands',
            'cta_text' => 'Shop Now',
            'sort_order' => 1,
            'is_active' => 1,
        ])->assertRedirect(route('admin.banners.index'));

        $banner = Banner::where('title', 'Festive OLED Sale')->firstOrFail();
        $this->actingAs($admin)->delete(route('admin.banners.destroy', $banner))
            ->assertRedirect(route('admin.banners.index'));
    }

    public function test_cms_pages_quill_editor_public_route_and_footer_links(): void
    {
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $page = Page::where('slug', 'about')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.pages.edit', $page))
            ->assertOk()
            ->assertSee('data-quill-editor', false);

        $this->actingAs($admin)->post(route('admin.pages.store'), [
            'title' => 'Shipping Policy',
            'slug' => 'shipping-policy',
            'content' => '<p>Same-day dispatch.</p><script>evil()</script>',
            'is_published' => 1,
        ])->assertRedirect(route('admin.pages.index'));

        $this->get('/page/shipping-policy')
            ->assertOk()
            ->assertSee('Shipping Policy')
            ->assertSee('Same-day dispatch.')
            ->assertDontSee('<script>', false);

        $draft = Page::create([
            'title' => 'Internal Draft',
            'slug' => 'internal-draft',
            'content' => '<p>Hidden</p>',
            'is_published' => false,
        ]);

        $this->get('/page/' . $draft->slug)->assertNotFound();
    }
}
