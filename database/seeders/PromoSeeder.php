<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Coupon;
use Illuminate\Database\Seeder;

class PromoSeeder extends Seeder
{
    public function run(): void
    {
        Coupon::updateOrCreate(
            ['code' => 'B2B500'],
            [
                'type' => Coupon::TYPE_FIXED,
                'value' => 500.00,
                'min_order_amount' => 5000.00,
                'max_discount' => 500.00,
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addYear(),
                'usage_limit' => 200,
                'used_count' => 0,
                'is_active' => true,
            ]
        );

        Banner::updateOrCreate(
            ['title' => 'OG Grade & OLED Bulk Restock'],
            [
                'subtitle' => 'Flat ₹500 OFF on wholesale orders above ₹5,000 — Use code B2B500',
                'image_path' => 'banners/wholesale-oled-offer.webp',
                'link_url' => '/brands',
                'cta_text' => 'Browse By Device',
                'sort_order' => 1,
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addYear(),
                'is_active' => true,
            ]
        );

        Banner::updateOrCreate(
            ['title' => 'Same-Day Dispatch for Verified Repair Shops'],
            [
                'subtitle' => 'Pre-tested displays, zero-cycle batteries & charging boards in bulk packs',
                'image_path' => 'banners/same-day-dispatch.webp',
                'link_url' => '/brands/apple',
                'cta_text' => 'Shop Apple Parts',
                'sort_order' => 2,
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addYear(),
                'is_active' => true,
            ]
        );
    }
}
