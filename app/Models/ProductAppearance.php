<?php

namespace App\Models;

use Database\Factories\ProductAppearanceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $code
 * @property int $product_color_id
 * @property int $wash_type_id
 * @property bool $is_active
 * @property-read ProductColor $color
 * @property-read WashType $washType
 */
#[Fillable(['code', 'product_color_id', 'wash_type_id', 'is_active'])]
class ProductAppearance extends Model
{
    /** @use HasFactory<ProductAppearanceFactory> */
    use HasFactory;

    /** @return BelongsTo<ProductColor, $this> */
    public function color(): BelongsTo
    {
        return $this->belongsTo(ProductColor::class, 'product_color_id');
    }

    /** @return BelongsTo<WashType, $this> */
    public function washType(): BelongsTo
    {
        return $this->belongsTo(WashType::class)->withTrashed();
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
