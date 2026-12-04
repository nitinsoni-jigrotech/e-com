<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $category_id
 * @property int $quality_tier_id
 * @property string $name
 * @property string $slug
 * @property string $part_code
 * @property string|null $sku
 * @property string|null $description
 * @property string $price
 * @property int $stock
 * @property int $min_order_qty
 * @property int|null $max_order_qty
 * @property int|null $qty_step
 * @property bool $has_variants
 * @property bool $is_active
 */
class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'quality_tier_id',
        'name',
        'slug',
        'part_code',
        'sku',
        'description',
        'price',
        'stock',
        'min_order_qty',
        'max_order_qty',
        'qty_step',
        'has_variants',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'quality_tier_id' => 'integer',
            'price' => 'decimal:2',
            'stock' => 'integer',
            'min_order_qty' => 'integer',
            'max_order_qty' => 'integer',
            'qty_step' => 'integer',
            'has_variants' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function qualityTier(): BelongsTo
    {
        return $this->belongsTo(QualityTier::class);
    }

    public function deviceModels(): BelongsToMany
    {
        return $this->belongsToMany(DeviceModel::class, 'device_model_product')
            ->withPivot('part_code')
            ->withTimestamps();
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->where('is_primary', true)->orderBy('sort_order');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function effectiveQtyStep(): int
    {
        return max(1, (int) ($this->qty_step ?? 1));
    }
}
