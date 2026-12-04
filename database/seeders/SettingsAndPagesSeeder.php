<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsAndPagesSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['key' => 'site_name', 'value' => 'RepairSource B2B', 'type' => 'string'],
            ['key' => 'site_logo', 'value' => null, 'type' => 'image'],
            ['key' => 'site_favicon', 'value' => null, 'type' => 'image'],
            ['key' => 'primary_color', 'value' => '#0F4C81', 'type' => 'color'],
            ['key' => 'secondary_color', 'value' => '#1E293B', 'type' => 'color'],
            ['key' => 'accent_color', 'value' => '#F59E0B', 'type' => 'color'],
            ['key' => 'whatsapp_order_number', 'value' => '919876543210', 'type' => 'string'],
            ['key' => 'contact_email', 'value' => 'orders@repairsource.test', 'type' => 'string'],
            ['key' => 'contact_phone', 'value' => '+91 98765 43210', 'type' => 'string'],
            ['key' => 'contact_address', 'value' => 'Shop 14, Gaffar Market Wholesale Hub, Karol Bagh, New Delhi 110005', 'type' => 'text'],
            ['key' => 'footer_text', 'value' => 'Wholesale smartphone parts & repair supplies for verified service centers and mobile retailers.', 'type' => 'text'],
            ['key' => 'social_links', 'value' => json_encode([
                'instagram' => 'https://instagram.com',
                'facebook' => 'https://facebook.com',
                'youtube' => 'https://youtube.com',
            ], JSON_THROW_ON_ERROR), 'type' => 'json'],
        ];

        foreach ($settings as $row) {
            Setting::updateOrCreate(['key' => $row['key']], $row);
        }

        $pages = [
            [
                'title' => 'Privacy Policy',
                'slug' => 'privacy-policy',
                'content' => '<p>We collect only essential business, contact, and shipping information required to fulfill your wholesale smartphone parts orders and coordinate dispatch updates.</p>',
                'meta_title' => 'Privacy Policy - RepairSource B2B',
                'meta_description' => 'Privacy policy for wholesale buyers.',
            ],
            [
                'title' => 'Terms & Conditions',
                'slug' => 'terms',
                'content' => '<p>All orders are subject to wholesale minimum order quantities, pre-dispatch QC verification, and manual payment confirmation prior to courier dispatch.</p>',
                'meta_title' => 'Terms & Conditions - RepairSource B2B',
                'meta_description' => 'Wholesale trade terms and conditions.',
            ],
            [
                'title' => 'Refund & Return Policy',
                'slug' => 'refund-return-policy',
                'content' => '<p>Displays and flex cables must be tested before removing protective films or applying adhesive. Warranty coverage follows the quality tier specified on each part.</p>',
                'meta_title' => 'Refund & Return Policy - RepairSource B2B',
                'meta_description' => 'Replacement and warranty terms for smartphone spare parts.',
            ],
            [
                'title' => 'About Us',
                'slug' => 'about',
                'content' => '<p>RepairSource B2B supplies tested Compatible, Compatible OLED, and OG Grade smartphone replacement parts directly to mobile repair technicians and dealers.</p>',
                'meta_title' => 'About Us - RepairSource B2B',
                'meta_description' => 'About our wholesale smartphone parts distribution.',
            ],
            [
                'title' => 'Contact Us',
                'slug' => 'contact',
                'content' => '<p>Reach our wholesale order desk Monday to Saturday, 10:00 AM – 7:30 PM IST via phone, email, or WhatsApp after placing your order.</p>',
                'meta_title' => 'Contact Us - RepairSource B2B',
                'meta_description' => 'Wholesale support and order desk contact details.',
            ],
        ];

        foreach ($pages as $page) {
            Page::updateOrCreate(['slug' => $page['slug']], $page + ['is_published' => true]);
        }
    }
}
