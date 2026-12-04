<?php

namespace Database\Seeders;

use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Brand;
use App\Models\Category;
use App\Models\DeviceModel;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\QualityTier;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $tiers = $this->seedQualityTiers();
        $categories = $this->seedCategories();
        $attrValues = $this->seedAttributes();
        $models = $this->seedBrandsAndModels();

        $this->seedProducts($tiers, $categories, $attrValues, $models);
    }

    /**
     * @return array<string, QualityTier>
     */
    private function seedQualityTiers(): array
    {
        $data = [
            [
                'name' => 'Compatible',
                'slug' => 'compatible',
                'badge_label' => 'Compatible',
                'badge_color' => '#64748B',
                'warranty_text' => '30 Days Replacement Warranty against manufacturing defects (before installation).',
                'sort_order' => 1,
            ],
            [
                'name' => 'Compatible OLED',
                'slug' => 'compatible-oled',
                'badge_label' => 'Compatible OLED',
                'badge_color' => '#D97706',
                'warranty_text' => '90 Days Replacement Warranty with tested touch IC and brightness calibration.',
                'sort_order' => 2,
            ],
            [
                'name' => 'OG Grade',
                'slug' => 'og-grade',
                'badge_label' => 'OG Grade',
                'badge_color' => '#059669',
                'warranty_text' => '6 Months Service Center Grade Warranty covering display, flex, and touch response.',
                'sort_order' => 3,
            ],
        ];

        $result = [];
        foreach ($data as $row) {
            $result[$row['slug']] = QualityTier::updateOrCreate(['slug' => $row['slug']], $row + ['is_active' => true]);
        }

        return $result;
    }

    /**
     * @return array<string, Category>
     */
    private function seedCategories(): array
    {
        $roots = [
            'displays-screens' => ['name' => 'Displays & Screens', 'sort_order' => 1],
            'batteries-power' => ['name' => 'Batteries & Power', 'sort_order' => 2],
            'charging-flex' => ['name' => 'Charging & Flex', 'sort_order' => 3],
            'housings-glass' => ['name' => 'Housings & Glass', 'sort_order' => 4],
            'accessories' => ['name' => 'Tools & Accessories', 'sort_order' => 5],
        ];

        $map = [];
        foreach ($roots as $slug => $meta) {
            $map[$slug] = Category::updateOrCreate(
                ['slug' => $slug],
                ['parent_id' => null, 'name' => $meta['name'], 'sort_order' => $meta['sort_order'], 'is_active' => true]
            );
        }

        $children = [
            'oled-displays' => ['parent' => 'displays-screens', 'name' => 'OLED Displays', 'sort_order' => 1],
            'lcd-displays' => ['parent' => 'displays-screens', 'name' => 'LCD Displays', 'sort_order' => 2],
            'internal-batteries' => ['parent' => 'batteries-power', 'name' => 'Internal Batteries', 'sort_order' => 1],
            'charging-ports' => ['parent' => 'charging-flex', 'name' => 'Charging Ports', 'sort_order' => 1],
            'back-glass' => ['parent' => 'housings-glass', 'name' => 'Back Glass', 'sort_order' => 1],
            'tempered-glass' => ['parent' => 'accessories', 'name' => 'Tempered Glass & Protection', 'sort_order' => 1],
        ];

        foreach ($children as $slug => $meta) {
            $map[$slug] = Category::updateOrCreate(
                ['slug' => $slug],
                [
                    'parent_id' => $map[$meta['parent']]->id,
                    'name' => $meta['name'],
                    'sort_order' => $meta['sort_order'],
                    'is_active' => true,
                ]
            );
        }

        return $map;
    }

    /**
     * @return array<string, AttributeValue>
     */
    private function seedAttributes(): array
    {
        $definitions = [
            'Colour' => ['Black', 'White', 'Blue', 'Gold'],
            'Version' => ['Standard', 'With IC', 'Pre-Cut Frame'],
        ];

        $values = [];
        $attrSort = 1;
        foreach ($definitions as $attrName => $valNames) {
            $attr = Attribute::updateOrCreate(
                ['slug' => Str::slug($attrName)],
                ['name' => $attrName, 'sort_order' => $attrSort++]
            );

            $valSort = 1;
            foreach ($valNames as $valName) {
                $slug = Str::slug($valName);
                $values[$slug] = AttributeValue::updateOrCreate(
                    ['attribute_id' => $attr->id, 'slug' => $slug],
                    ['value' => $valName, 'sort_order' => $valSort++]
                );
            }
        }

        return $values;
    }

    /**
     * @return array<string, DeviceModel>
     */
    private function seedBrandsAndModels(): array
    {
        $brandsData = [
            'apple' => [
                'name' => 'Apple',
                'sort_order' => 1,
                'models' => [
                    ['name' => 'iPhone 13', 'popular' => true],
                    ['name' => 'iPhone 14 Pro', 'popular' => true],
                    ['name' => 'iPhone 15', 'popular' => true],
                    ['name' => 'iPhone 15 Pro Max', 'popular' => false],
                ],
            ],
            'samsung' => [
                'name' => 'Samsung',
                'sort_order' => 2,
                'models' => [
                    ['name' => 'Galaxy S23', 'popular' => true],
                    ['name' => 'Galaxy S24 Ultra', 'popular' => true],
                    ['name' => 'Galaxy A54 5G', 'popular' => false],
                ],
            ],
            'xiaomi' => [
                'name' => 'Xiaomi',
                'sort_order' => 3,
                'models' => [
                    ['name' => 'Redmi Note 12', 'popular' => true],
                    ['name' => 'Redmi Note 13 Pro', 'popular' => false],
                    ['name' => 'Xiaomi 14', 'popular' => false],
                ],
            ],
        ];

        $models = [];
        foreach ($brandsData as $brandSlug => $brandMeta) {
            $brand = Brand::updateOrCreate(
                ['slug' => $brandSlug],
                ['name' => $brandMeta['name'], 'sort_order' => $brandMeta['sort_order'], 'is_active' => true]
            );

            $sort = 1;
            foreach ($brandMeta['models'] as $modelMeta) {
                $slug = Str::slug($modelMeta['name']);
                $models[$slug] = DeviceModel::updateOrCreate(
                    ['brand_id' => $brand->id, 'slug' => $slug],
                    [
                        'name' => $modelMeta['name'],
                        'is_popular' => $modelMeta['popular'],
                        'sort_order' => $sort++,
                        'is_active' => true,
                    ]
                );
            }
        }

        return $models;
    }

    /**
     * @param  array<string, QualityTier>  $tiers
     * @param  array<string, Category>  $categories
     * @param  array<string, AttributeValue>  $attrValues
     * @param  array<string, DeviceModel>  $models
     */
    private function seedProducts(array $tiers, array $categories, array $attrValues, array $models): void
    {
        $catalog = [
            ['iPhone 13 OLED Display Assembly', 'oled-displays', 'og-grade', 'APL-13-DSP-OG', 'SKU-1001', 4850, 45, 2, 50, 1, ['iphone-13'], ['standard', 'with-ic']],
            ['iPhone 13 Soft OLED Display', 'oled-displays', 'compatible-oled', 'APL-13-DSP-CO', 'SKU-1002', 3150, 80, 2, 100, 2, ['iphone-13'], []],
            ['iPhone 14 Pro LTPO OLED Screen', 'oled-displays', 'og-grade', 'APL-14P-DSP-OG', 'SKU-1003', 8900, 25, 1, 20, null, ['iphone-14-pro'], []],
            ['iPhone 15 OLED Replacement Panel', 'oled-displays', 'compatible-oled', 'APL-15-DSP-CO', 'SKU-1004', 6400, 32, 2, 40, 2, ['iphone-15'], []],
            ['iPhone 15 Pro Max Super Retina Display', 'oled-displays', 'og-grade', 'APL-15PM-DSP-OG', 'SKU-1005', 14200, 18, 1, 10, null, ['iphone-15-pro-max'], []],
            ['iPhone 13 / 14 Zero-Cycle Battery', 'internal-batteries', 'og-grade', 'APL-13-BAT-OG', 'SKU-1006', 920, 120, 5, 100, 5, ['iphone-13'], ['standard', 'with-ic']],
            ['iPhone 14 Pro High-Capacity Battery', 'internal-batteries', 'compatible', 'APL-14P-BAT-CP', 'SKU-1007', 740, 95, 5, 100, 5, ['iphone-14-pro'], []],
            ['iPhone 15 USB-C Charging Flex Cable', 'charging-ports', 'og-grade', 'APL-15-CHG-OG', 'SKU-1008', 680, 75, 5, null, 5, ['iphone-15', 'iphone-15-pro-max'], ['black', 'white']],
            ['iPhone 13 / 14 Pro Back Glass Housing', 'back-glass', 'compatible', 'APL-BKG-CP', 'SKU-1009', 410, 140, 5, 100, 5, ['iphone-13', 'iphone-14-pro'], ['black', 'blue', 'gold']],
            ['iPhone 13-15 Bulk 9H Tempered Glass (Pack)', 'tempered-glass', 'compatible', 'APL-TG-BULK', 'SKU-1010', 45, 500, 10, 500, 10, ['iphone-13', 'iphone-14-pro', 'iphone-15'], []],

            ['Galaxy S23 Dynamic AMOLED Display', 'oled-displays', 'og-grade', 'SAM-S23-DSP-OG', 'SKU-1011', 6700, 30, 1, 30, null, ['galaxy-s23'], ['black', 'pre-cut-frame']],
            ['Galaxy S24 Ultra Service Pack Display', 'oled-displays', 'og-grade', 'SAM-S24U-DSP-OG', 'SKU-1012', 13500, 15, 1, 15, null, ['galaxy-s24-ultra'], []],
            ['Galaxy A54 5G Compatible OLED Combo', 'oled-displays', 'compatible-oled', 'SAM-A54-DSP-CO', 'SKU-1013', 2450, 65, 2, 50, 2, ['galaxy-a54-5g'], []],
            ['Galaxy S23 / A54 Charging Sub-Board', 'charging-ports', 'og-grade', 'SAM-CHG-OG', 'SKU-1014', 390, 110, 5, 100, 5, ['galaxy-s23', 'galaxy-a54-5g'], []],
            ['Galaxy S24 Ultra Original Battery EB-BS928', 'internal-batteries', 'og-grade', 'SAM-S24U-BAT-OG', 'SKU-1015', 1480, 60, 2, 50, 2, ['galaxy-s24-ultra'], []],
            ['Galaxy S23 Back Glass Cover', 'back-glass', 'compatible', 'SAM-S23-BKG-CP', 'SKU-1016', 320, 90, 5, 100, 5, ['galaxy-s23'], ['black', 'white']],

            ['Redmi Note 12 Incell LCD Combo', 'lcd-displays', 'compatible', 'XIA-RN12-DSP-CP', 'SKU-1017', 1180, 150, 5, 200, 5, ['redmi-note-12'], []],
            ['Redmi Note 13 Pro AMOLED Assembly', 'oled-displays', 'compatible-oled', 'XIA-RN13P-DSP-CO', 'SKU-1018', 2950, 55, 2, 50, 2, ['redmi-note-13-pro'], []],
            ['Xiaomi 14 5100mAh Internal Battery', 'internal-batteries', 'og-grade', 'XIA-14-BAT-OG', 'SKU-1019', 1120, 70, 3, 60, 3, ['xiaomi-14'], []],
            ['Xiaomi Note 12 / 13 Pro Charging PCB', 'charging-ports', 'compatible', 'XIA-CHG-CP', 'SKU-1020', 210, 200, 10, 200, 10, ['redmi-note-12', 'redmi-note-13-pro'], []],
        ];

        foreach ($catalog as $idx => $item) {
            [
                $name, $catSlug, $tierSlug, $partCode, $sku,
                $price, $stock, $minQty, $maxQty, $step,
                $modelSlugs, $variantValueSlugs,
            ] = $item;

            $hasVariants = count($variantValueSlugs) > 0;
            $slug = Str::slug($name);

            $product = Product::updateOrCreate(
                ['slug' => $slug],
                [
                    'category_id' => $categories[$catSlug]->id,
                    'quality_tier_id' => $tiers[$tierSlug]->id,
                    'name' => $name,
                    'part_code' => $partCode,
                    'sku' => $hasVariants ? null : $sku,
                    'description' => "Wholesale B2B grade {$name} ({$partCode}). Pre-tested before dispatch for professional repair shops.",
                    'price' => $price,
                    'stock' => $hasVariants ? 0 : $stock,
                    'min_order_qty' => $minQty,
                    'max_order_qty' => $maxQty,
                    'qty_step' => $step,
                    'has_variants' => $hasVariants,
                    'is_active' => true,
                ]
            );

            $pivotData = [];
            foreach ($modelSlugs as $mSlug) {
                $pivotData[$models[$mSlug]->id] = ['part_code' => $partCode.'-'.strtoupper(substr($mSlug, 0, 4))];
            }
            $product->deviceModels()->sync($pivotData);

            ProductImage::updateOrCreate(
                ['product_id' => $product->id, 'sort_order' => 0],
                ['path' => 'products/placeholder-part-'.(($idx % 4) + 1).'.webp', 'alt_text' => $name, 'is_primary' => true]
            );

            if ($hasVariants) {
                foreach ($variantValueSlugs as $vIdx => $valSlug) {
                    $attrVal = $attrValues[$valSlug];
                    $combKey = ProductVariant::buildCombinationKey([$attrVal->id]);
                    $variant = ProductVariant::updateOrCreate(
                        ['product_id' => $product->id, 'combination_key' => $combKey],
                        [
                            'sku' => $sku.'-V'.($vIdx + 1),
                            'label' => $attrVal->value,
                            'price' => $price + ($vIdx * 150),
                            'stock' => max(10, $stock - ($vIdx * 8)),
                            'is_active' => true,
                        ]
                    );
                    $variant->attributeValues()->sync([$attrVal->id]);
                }
            }
        }
    }
}
