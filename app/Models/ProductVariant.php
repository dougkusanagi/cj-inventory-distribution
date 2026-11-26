<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Variante de um produto por tamanho, identificada pelo SKU emitido.
 *
 * @property int $id
 * @property int $product_id
 * @property int $product_appearance_id
 * @property string $size
 * @property string $sku
 */
#[Fillable(['product_id', 'product_appearance_id', 'size', 'sku'])]
class ProductVariant extends Model
{
    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    /** @return BelongsTo<ProductAppearance, $this> */
    public function appearance(): BelongsTo
    {
        return $this->belongsTo(ProductAppearance::class, 'product_appearance_id');
    }
}
