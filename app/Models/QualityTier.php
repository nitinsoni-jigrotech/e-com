<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string $badge_label
 * @property string $badge_color
 * @property string $warranty_text
 * @property int $sort_order
 * @property bool $is_active
 */
class QualityTier extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'badge_label',
        'badge_color',
        'warranty_text',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
